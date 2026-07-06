# Keyboard Shortcuts Implementation

This document describes the keyboard shortcuts implemented in Autocare from the reference in `documentation/Shortcut_Key.md`.

The reference file includes shortcuts from Swastik Gold and TallyPrime. Autocare does not implement every TallyPrime concept, so the implementation maps only shortcuts that have a clear and safe equivalent in this application.

## Scope

Shortcuts are implemented globally through `resources/views/partials/keyboard-shortcuts.blade.php` and included from `resources/views/layouts/app.blade.php`.

The same controller runs in:

- normal full-page layout
- tab iframe layout

The script uses the existing `openTab()` behavior where available, so shortcuts open screens consistently with sidebar navigation.

## Implemented Shortcuts

| Shortcut | Autocare behavior |
| --- | --- |
| `Ctrl + S` | Save or submit the active non-GET form. |
| `Ctrl + A` | Accept/save the active form, matching Tally-style accept behavior. |
| `Ctrl + P` | Open the current PDF/print action if present; otherwise call browser print. |
| `Alt + P` | Same as print/PDF. |
| `Esc` | Blur active field, close current UI/tab when possible, or go back. |
| `Alt + G` | Focus global search / Go To. |
| `Ctrl + G` | Focus global search / Switch To equivalent. |
| `Ctrl + K` | Focus global search. |
| `Ctrl + F1` | Show in-app shortcut help. |
| `F4` | Open Payment Voucher create screen. |
| `F5` | Open Payment Voucher create screen. |
| `F6` | Open Receipt Voucher create screen. |
| `F7` | Open Journal Entry create screen. |
| `F8` | Open Sales Bill create screen. |
| `F9` | Open Purchase create screen. |
| `F10` | Open Ledger Vouchers list. |
| `F11` | Open Settings / configuration screen when permitted. |
| `F12` | Open Settings / configuration screen when permitted. |
| `Alt + A` | Click a visible create/add action on the current page; falls back to Sales Bill create. |
| `Alt + C` | Click a visible create/add action on the current page. |
| `Alt + D` | Click a visible delete action on the current page. |
| `Alt + E` | Click a visible export action on the current page. |
| `Alt + K` | Open Settings / company menu equivalent. |
| `Alt + M` | Open SMS module when permitted. |
| `Alt + X` | Click a visible cancel action on the current page. |

## Native Browser/Form Keys

These keys are intentionally left to the browser and form controls:

| Shortcut | Behavior |
| --- | --- |
| `Tab` | Move to next field. |
| `Shift + Tab` | Move to previous field. |
| `Enter` | Use native form/control behavior. |
| `Backspace` | Use native field-editing behavior. |
| `Ctrl + C` | Copy selected text. |
| `Ctrl + V` | Paste copied text. |
| `Home` / `End` | Native field or page movement. |
| Arrow keys | Native field, table, and page movement. |
| `Page Up` / `Page Down` | Native page movement unless a page component overrides it. |

## Permission Handling

Navigation shortcuts only include routes that the authenticated user is allowed to access.

If a user lacks permission for a target route, the shortcut does nothing instead of opening a forbidden page.

## Context Actions

Some shortcuts are context-sensitive:

- `Ctrl + S` submits the focused form first.
- `Ctrl + P` prefers visible PDF/print/export links before using `window.print()`.
- `Alt + A`, `Alt + C`, `Alt + D`, `Alt + E`, and `Alt + X` click visible page actions where present.

Pages can opt into more precise behavior by adding these attributes:

- `data-shortcut="save"`
- `data-shortcut="print"`
- `data-shortcut="create"`
- `data-shortcut="edit"`
- `data-shortcut="delete"`
- `data-shortcut="cancel"`
- `data-shortcut="export"`
- `data-shortcut="close"`

## Not Implemented

The following reference shortcuts were not implemented because Autocare does not currently have an equivalent concept or because browser/native behavior is safer:

| Reference shortcut | Reason |
| --- | --- |
| `Ctrl + O` | The application does not have a desktop-style company file open flow. |
| `Alt + F4` | Browser/application close is controlled by the operating system/browser. |
| `Ctrl + Alt + R` | No company-data rewrite feature exists. |
| `Ctrl + Alt + B` | No build-info screen exists. |
| `Ctrl + Alt + T` | No TDL/add-on detail screen exists. |
| `+` / `-` | No global next/previous artifact behavior exists. |
| `Alt + Enter` | No global expandable table-group contract exists. |
| `Ctrl + N` | No global calculator panel exists. |
| `Ctrl + Q` | Browser/app exit is not handled globally. |
| `Alt + I` | No report-level insert voucher contract exists. |
| `Alt + 2` | No global duplicate-voucher contract exists. |
| `Ctrl + R` | No global retrieve narration/remove report entry contract exists. |
| `Alt + T`, `Alt + U`, `Ctrl + U` | No global hide/show report lines feature exists. |
| Report selection shortcuts | Multi-line report selection is not implemented globally. |
| `Alt + V` | GST portal/manufacturing journal behavior is Tally-specific. |
| `Alt + 4` / `Ctrl + 4` | Base currency symbol insertion is not implemented. |
| `Ctrl + I` | No global additional-details panel contract exists. |
| `F3`, `Alt + F3`, `Ctrl + F3` | Multi-company switching/shutdown is not implemented as Tally does it. |
| `Alt + Y`, `Alt + Z`, `Alt + O` | Tally-specific company/import/exchange menus are not present. |
| `Ctrl + W` | Data-entry language switching is not implemented globally. |
| Report column/filter/view shortcuts | Autocare reports do not share a common column/filter shortcut API yet. |
| `Ctrl + F4`, `Ctrl + F5`, `Ctrl + F6`, `Ctrl + F7`, `Ctrl + F8`, `Ctrl + F9` | Matching payroll/rejection/physical-stock/order voucher screens are not implemented as direct global shortcuts. |
| `Ctrl + T`, `Ctrl + F`, `Ctrl + H`, `Ctrl + L`, `Alt + J` | Voucher status/autofill/mode/statutory-adjustment behaviors do not have a global implementation. |

## Future Work

To implement more of the reference list safely, first add explicit application features or common page contracts for:

- duplicate voucher
- calculator panel
- report row selection
- report detail/condensed toggles
- report column actions
- voucher mode switching
- post-dated or optional voucher flags