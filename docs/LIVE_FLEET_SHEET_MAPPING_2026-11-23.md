# Live Fleet Sheet Mapping — 2026-11-23

## Source workbooks

| FleetDesk source | Google Sheet | Read mode | Role |
|---|---|---|---|
| `CONSOLIDATED_TRUCKS` | [Consolidated Trucks](https://docs.google.com/spreadsheets/d/1zB43VCc59TjxPVNdIIH3SFygjPNnVejH2oFB6WzKvcU/edit) | Read only | Ngwerere registered fleets and Nakonde unregistered fleets |
| `NGWERERE_21MILES` | [Ngwerere_21Miles_Trucks](https://docs.google.com/spreadsheets/d/1bkJ2BxFxl7e0xm4KPv8vgA14N5kY1NWae58Sm085Tg8/edit) | Read only | 21 Miles register, unregistered lists, and tracking snapshot |

The app configuration and `spreadsheet_sources` now point at these IDs. Outbound Sheet sync remains disabled (`fleet_sheet_sync_enabled=0`). The Google API client used for these sources requests `SPREADSHEETS_READONLY`; no Sheet cells or structure were changed.

## Field mapping

### Consolidated Trucks

- `Ngwerere_Tankers_status`: column B = Horse make; C = Horse registration; D = Tanker registration; E = comment; F = source status (`ACTIVE`/`INACTIVE`). Data starts on row 3.
- `Ngwerere_Flatbeds_Status`: same columns, with D identifying a Flatbed. Data starts on row 3.
- `Nakonde_Tankers_unregistered`: A = Horse identifier; B = Tanker identifier; D = `TruckPark Name`.
- `Nakonde_Flatbed_unregistered`: A = Horse; B = attached Flatbed; C and D = unattached Flatbeds; E = `TruckPark Name`.
- The sheet/tab names say Nakonde, but complete rows explicitly name the TruckPark. FleetDesk has no matching yard-catalog entry for Kenmugala, so 94 complete identifiers with `TruckPark Name=Kenmugala` are left unassigned and the source name is retained in provenance. The shortened PowerTools/MARSTAN codes are not promoted to assets. These names were not silently mapped to the broader Nakonde yard.
- The `21Miles_Tankers_Unregistered` and `21Miles_Flatbed_Unregistered` tabs duplicate the corresponding lists in the Ngwerere/21 Miles workbook. They are retained as source tabs but the roster importer uses the Ngwerere/21 Miles copy once to avoid double-counting.
- `DASHBOARD` and `Maintanance` are reference/report tabs, not asset registers.

### Ngwerere_21Miles_Trucks

- `Registered_21Miles`: A/B = Horse/Tanker; D/E = Horse/trailer. Data starts on row 3. The row structure contains overlapping type labels and at least one differing Horse identifier, so the app's existing asset classifications were retained for 11 conflicting trailer identifiers. Pair relationships were not auto-approved.
- `Unregistered_Ngwerere`: rows 2–3 list Flatbeds with IT-only identifiers; rows 7–8 list Horses with IT-only identifiers.
- `Unregistered_21Miles`: column A after the title row contains 21 Miles tanker identifiers.
- `Unregistered_21Miles_NoTrailer`: column A after the title row contains Horse identifiers; the tab title and header wording are inconsistent, so it was mapped as unregistered Horses based on its source heading and dashboard count.
- `Ngwerere`: tracking snapshot only. It is not used as the asset roster, nor are its reported geofences converted to permanent yard assignments.
- `Dashboard` and `Breakdown` are report/reference tabs; they do not create assets.

## Import result

- 709 distinct, full-length asset identifiers were resolved: 328 Horses, 306 Tankers, and 75 Flatbeds.
- 608 matched FleetDesk assets were reconciled in place, preserving their primary keys and all certificate/history references.
- 101 assets were added (34 Horses and 67 Tankers).
- 5 FleetDesk assets were absent from the source snapshot. They are archived (`is_active=0`), not physically deleted, to preserve their existing operation-request and asset-change history. Two had already been archived.
- The source reported 423 assets as `ACTIVE` and 64 as `INACTIVE`; these were mapped to FleetDesk status. 222 records did not have a single reliable status in the source (including one duplicated identifier with conflicting status), so their existing status was preserved or left unreported.
- 96 identifier observations were too short or malformed to identify an asset safely, mostly shortened Nakonde codes. They were not created as assets. Period-only placeholders and blank cells were ignored.
- 94 complete Nakonde-tab assets remain without a FleetDesk yard assignment because their `TruckPark Name` is Kenmugala and that name is not in the yard catalog. The source name and row provenance are retained; this avoids a false Nakonde assignment. PowerTools and MARSTAN appear with abbreviated codes and stay out of the asset table until complete identifiers are available.
- 11 21 Miles trailer IDs occur under conflicting tanker/flatbed labels. The prior FleetDesk classification was retained for those IDs; the source discrepancy remains reviewable in the original Sheet.
- Horse + Trailer links were not created by this roster import. The app requires those relationships to use its separate approval flow, and the 21 Miles pair sheet contains conflicts. The existing approved link was preserved. Driver assignments were not imported because neither workbook provides a driver assignment roster.
- All 1,319 approved, 1 declined, and 1 superseded certificate submissions remain unchanged. Existing trip, assignment, work-order, inspection, and link records were preserved.

## Snapshot staging

The new workbooks were staged from Sheets in read-only mode after the import:

- Consolidated Trucks: 8 tabs, 446 raw rows (sync run 15).
- Ngwerere_21Miles_Trucks: 7 tabs, 358 raw rows (sync run 16).
- Total: 15 tabs and 804 raw rows staged. Staging did not write to the asset table or to Google Sheets.

## Re-running safely

`google/import-live-fleet-roster.php` defaults to a dry run. It refuses to apply while outbound sync is enabled, preserves matching asset IDs, archives source-absent assets instead of deleting them, and checks that certificate and operational record counts remain unchanged. Review its dry-run output before using `--apply`.

Database backup taken before the refresh: `C:\xampp\secure\fleet\backups\fleet_management_before_live_roster_20261123_212418.sql`.

Database backup taken before the TruckPark location correction: `C:\xampp\secure\fleet\backups\fleet_management_before_truckpark_correction_20261123_213413.sql`.

Machine-readable import summary: `reports/reconciliation/live_sheet_asset_import_20261123_212437.json`.
Machine-readable location correction summary: `reports/reconciliation/nakonde_truckpark_location_correction_20261123_213421.json`.
