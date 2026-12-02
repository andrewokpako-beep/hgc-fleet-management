<?php
declare(strict_types=1);

/**
 * Small compatibility adapter for the application's legacy MySQL SQL when
 * the configured backend is PostgreSQL. New SQL should use portable syntax.
 */
final class FleetPDO extends PDO
{
    public function __construct(string $dsn, ?string $username = null, ?string $password = null, array $options = [])
    {
        parent::__construct($dsn, $username, $password, $options);
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare($this->adapt($query), $options);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $query = $this->adapt($query);
        return $fetchMode === null
            ? parent::query($query)
            : parent::query($query, $fetchMode, ...$fetchModeArgs);
    }

    public function exec(string $statement): int|false
    {
        return parent::exec($this->adapt($statement));
    }

    public function lastInsertId(?string $name = null): string|false
    {
        if ($this->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql' && $name === null) {
            return (string)parent::query('SELECT LASTVAL()')->fetchColumn();
        }
        return parent::lastInsertId($name);
    }

    private function adapt(string $sql): string
    {
        if ($this->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql') return $sql;
        $sql = self::quoteMysqlTokens($sql);
        $sql = preg_replace('/\bDATABASE\s*\(\s*\)/i', 'CURRENT_DATABASE()', $sql) ?? $sql;
        $sql = preg_replace('/\bCURDATE\s*\(\s*\)/i', 'CURRENT_DATE', $sql) ?? $sql;
        $sql = preg_replace_callback('/\bINTERVAL\s+(\d+)\s+(SECOND|MINUTE|HOUR|DAY|WEEK|MONTH|YEAR)\b/i', static function(array $m): string {
            $unit = strtolower($m[2]);
            if (!str_ends_with($unit, 's')) $unit .= 's';
            return "INTERVAL '" . $m[1] . ' ' . $unit . "'";
        }, $sql) ?? $sql;
        $sql = self::replaceCalls($sql, 'IFNULL', static fn(array $a): string => 'COALESCE(' . implode(',', $a) . ')');
        $sql = self::replaceCalls($sql, 'DATE_ADD', static fn(array $a): string => count($a) === 2 ? '(' . $a[0] . ' + ' . $a[1] . ')' : 'DATE_ADD(' . implode(',', $a) . ')');
        $sql = self::replaceCalls($sql, 'DATE_SUB', static fn(array $a): string => count($a) === 2 ? '(' . $a[0] . ' - ' . $a[1] . ')' : 'DATE_SUB(' . implode(',', $a) . ')');
        $sql = self::replaceCalls($sql, 'DATEDIFF', static fn(array $a): string => count($a) === 2 ? '(CAST(' . $a[0] . ' AS DATE) - CAST(' . $a[1] . ' AS DATE))' : 'DATEDIFF(' . implode(',', $a) . ')');
        $sql = self::replaceCalls($sql, 'TIMESTAMPDIFF', static function(array $a): string {
            if (count($a) !== 3) return 'TIMESTAMPDIFF(' . implode(',', $a) . ')';
            $unit = strtoupper(trim($a[0], " '"));
            $factor = match ($unit) { 'SECOND' => 1, 'MINUTE' => 60, 'HOUR' => 3600, 'DAY' => 86400, default => null };
            $start = preg_replace('/^\?$/', 'CAST(? AS TIMESTAMPTZ)', trim($a[1])) ?? $a[1];
            return $factor === null ? 'TIMESTAMPDIFF(' . implode(',', $a) . ')' : '(EXTRACT(EPOCH FROM (' . $a[2] . ' - ' . $start . ')) / ' . $factor . ')';
        });
        $sql = self::replaceCalls($sql, 'JSON_UNQUOTE', static fn(array $a): string => count($a) === 1 ? '(' . $a[0] . ' #>> \'{}\')' : 'JSON_UNQUOTE(' . implode(',', $a) . ')');
        $sql = self::replaceCalls($sql, 'IF', static fn(array $a): string => count($a) === 3 ? '(CASE WHEN ' . $a[0] . ' THEN ' . $a[1] . ' ELSE ' . $a[2] . ' END)' : 'IF(' . implode(',', $a) . ')');
        $sql = self::replaceCalls($sql, 'SUM', static function(array $a): string {
            // PostgreSQL cannot SUM booleans. A boolean expression of any
            // comparison shape is equivalent to counting rows that match.
            if (count($a) !== 1 || !preg_match('/(?:[=<>]|\bAND\b|\bOR\b|\bIS\b|\bLIKE\b)/i', $a[0])) return 'SUM(' . implode(',', $a) . ')';
            return 'COUNT(*) FILTER (WHERE ' . $a[0] . ')';
        });
        $sql = self::replaceGroupConcat($sql);
        $sql = preg_replace('/<=>/', 'IS NOT DISTINCT FROM', $sql) ?? $sql;
        $sql = preg_replace('/\bNOT\s+LIKE\b/i', 'NOT ILIKE', $sql) ?? $sql;
        $sql = preg_replace('/\bLIKE\b/i', 'ILIKE', $sql) ?? $sql;
        $sql = preg_replace_callback("/SELECT\\s+GET_LOCK\\s*\\(\\s*'([^']+)'\\s*,\\s*0\\s*\\)/i", static fn(array $m): string => "SELECT CASE WHEN pg_try_advisory_lock(hashtextextended('" . str_replace("'", "''", $m[1]) . "',0)) THEN 1 ELSE 0 END", $sql) ?? $sql;
        $sql = preg_replace_callback("/SELECT\\s+RELEASE_LOCK\\s*\\(\\s*'([^']+)'\\s*\\)/i", static fn(array $m): string => "SELECT pg_advisory_unlock(hashtextextended('" . str_replace("'", "''", $m[1]) . "',0))", $sql) ?? $sql;
        if (preg_match('/\bINSERT\s+IGNORE\s+INTO\b/i', $sql)) {
            $sql = preg_replace('/\bINSERT\s+IGNORE\s+INTO\b/i', 'INSERT INTO', $sql, 1) ?? $sql;
            $sql = rtrim($sql, " ;\t\n\r") . ' ON CONFLICT DO NOTHING';
        }
        if (stripos($sql, 'ON DUPLICATE KEY UPDATE') !== false) $sql = $this->adaptUpsert($sql);
        return $sql;
    }

    private static function quoteMysqlTokens(string $sql): string
    {
        $out = ''; $single = false; $double = false; $backtick = false; $length = strlen($sql);
        for ($i=0; $i<$length; $i++) {
            $c=$sql[$i]; $next=$sql[$i+1] ?? '';
            if ($single) { $out.=$c; if ($c==='\\' && $next!=='') {$out.=$next;$i++;continue;} if ($c==="'") {if($next==="'"){$out.=$next;$i++;}else{$single=false;}} continue; }
            if ($double) { if($c==='\\'&&$next!==''){$out.=$next;$i++;continue;} if($c==='"'){if($next==='"'){$out.="''";$i++;}else{$out.="'";$double=false;}}else{$out.=$c==="'"?"''":$c;} continue; }
            if ($backtick) { if($c==='`'){if($next==='`'){$out.='`';$i++;}else{$out.='"';$backtick=false;}}else{$out.=$c;} continue; }
            if ($c==="'") {$single=true;$out.=$c;} elseif($c==='"') {$double=true;$out.="'";} elseif($c==='`') {$backtick=true;$out.='"';} else {$out.=$c;}
        }
        return $out;
    }

    private static function replaceCalls(string $sql, string $name, callable $replace): string
    {
        $out='';$cursor=0;$length=strlen($sql);$pattern='/\b'.preg_quote($name,'/').'\s*\(/i';
        while($cursor<$length&&preg_match($pattern,$sql,$m,PREG_OFFSET_CAPTURE,$cursor)){
            $start=$m[0][1];$open=$start+strlen($m[0][0])-1;$depth=1;$quote=null;$i=$open+1;
            for(;$i<$length&&$depth>0;$i++){$c=$sql[$i];$n=$sql[$i+1]??'';if($quote!==null){if($c==='\\'){$i++;continue;}if($c===$quote){if($n===$quote){$i++;continue;}$quote=null;}continue;}if($c==="'"||$c==='"'){$quote=$c;continue;}if($c==='(')$depth++;elseif($c===')')$depth--;}
            if($depth!==0){$out.=substr($sql,$cursor);return $out;}
            $inside=substr($sql,$open+1,$i-$open-2);$args=self::splitArgs($inside);$out.=substr($sql,$cursor,$start-$cursor).$replace($args);$cursor=$i;
        }
        return $out.substr($sql,$cursor);
    }

    private static function splitArgs(string $inside): array
    {
        $args=[];$start=0;$depth=0;$quote=null;$length=strlen($inside);
        for($i=0;$i<$length;$i++){$c=$inside[$i];$n=$inside[$i+1]??'';if($quote!==null){if($c==='\\'){$i++;continue;}if($c===$quote){if($n===$quote){$i++;continue;}$quote=null;}continue;}if($c==="'"||$c==='"'){$quote=$c;continue;}if($c==='(')$depth++;elseif($c===')')$depth--;elseif($c===','&&$depth===0){$args[]=trim(substr($inside,$start,$i-$start));$start=$i+1;}}
        $args[]=trim(substr($inside,$start));return $args;
    }

    private static function replaceGroupConcat(string $sql): string
    {
        return self::replaceCalls($sql,'GROUP_CONCAT',static function(array $a):string{
            if(count($a)!==1)return 'GROUP_CONCAT('.implode(',',$a).')';
            if(preg_match('/^(.*?)\s+ORDER\s+BY\s+(.*?)\s+SEPARATOR\s+(.+)$/is',$a[0],$m))return 'STRING_AGG('.trim($m[1]).', '.trim($m[3]).' ORDER BY '.trim($m[2]).')';
            return 'STRING_AGG('.$a[0].", ',' )";
        });
    }

    private function adaptUpsert(string $sql): string
    {
        if (!preg_match('/\bINSERT\s+INTO\s+([A-Za-z_][A-Za-z0-9_]*)\s*\(([^)]+)\)/i',$sql,$insert)) throw new RuntimeException('Could not determine PostgreSQL conflict columns for an upsert.');
        $table=$insert[1];$insertColumns=array_map(static fn($v)=>strtolower(trim($v," `\"")),explode(',',$insert[2]));
        $metadata=parent::query("SELECT array_agg(a.attname ORDER BY k.ordinality) AS cols FROM pg_index i CROSS JOIN LATERAL regexp_split_to_table(i.indkey::text, '\\s+') WITH ORDINALITY AS k(attnum,ordinality) JOIN pg_attribute a ON a.attrelid=i.indrelid AND a.attnum=k.attnum::smallint WHERE i.indrelid='public.\"".$table."\"'::regclass AND i.indisunique AND i.indpred IS NULL GROUP BY i.indexrelid ORDER BY count(*)")->fetchAll(PDO::FETCH_COLUMN);
        $conflict=[];
        foreach($metadata as $candidate){$cols=is_array($candidate)?$candidate:explode(',',trim((string)$candidate,'{}'));if($cols&&count(array_diff(array_map('strtolower',$cols),$insertColumns))===0){$conflict=$cols;break;}}
        if(!$conflict)throw new RuntimeException('No matching PostgreSQL unique constraint was found for upsert table '.$table.'.');
        $pos=stripos($sql,'ON DUPLICATE KEY UPDATE');$assignments=trim(substr($sql,$pos+strlen('ON DUPLICATE KEY UPDATE')));
        $assignments=preg_replace_callback('/\bVALUES\s*\(\s*`?([A-Za-z_][A-Za-z0-9_]*)`?\s*\)/i',static fn($m)=>'EXCLUDED."'.$m[1].'"',$assignments)??$assignments;
        $prefix=rtrim(substr($sql,0,$pos));
        return $prefix.' ON CONFLICT ('.implode(',',array_map(static fn($c)=>'"'.$c.'"',$conflict)).') DO UPDATE SET '.$assignments;
    }
}
