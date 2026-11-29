# Easy POS – Windows desktop point-of-sale

Offline desktop POS (Electron). No database server needed – all data lives in **one file** and is backed up automatically.

## Features
- **Barcode scanner** – scan anywhere on the POS screen: the item with that exact barcode is added automatically (beep on success, error for unknown codes); works with or without an Enter suffix.
- **Full invoice delete** – delete one or many invoices (stock and credit reversed, reason required, DELETE confirmation for bulk), a **Deleted invoices log** and **Restore**; Void still available.
- **Invoice layout & margins** – editable top/bottom/left/right margins (negative top supported) per paper type with a live preview and margin guides; fixes the large blank top gap on thermal printers.
- **Fast POS screen** – item grid, barcode scanner / search box, bill panel, hold & recall bills, discount (amount or %), tax, quick cash.
- **Full keyboard control** – `F2` search · `F3` customer · `F4` discount · `↑↓` select line · `+ −` qty · `*` type qty · `Del` remove · `F6` hold · `F7` recall · `F8` clear · `F9` pay · `F10` quick cash + print · `Ctrl+P` reprint · `Alt+1…8` pages · `F11` full screen · `F1` help.
- **Items** – barcode, category, unit, **cost price** and **selling price** (live margin), stock, low-stock alert, add-stock.
- **Customers & credit** – create customers (also inside the POS), credit limit, opening balance, sell on credit, receive payments, running ledger, receivables report.
- **Printing** – 58 mm and 80 mm thermal receipts, A4 invoice, choose printer, silent print, preview, reprint.
- **Inventory** – stock levels, stock-take / adjustments (damage, expiry, count) and a full **inventory log** of every stock movement.
- **GRN & suppliers** – goods-received notes that raise stock and update cost price, supplier credit balances, **supplier payments** and ledgers.
- **Daily cash book** – opening, cash in/out, closing, manual entries and day-close cash count with over/short.
- **Edit saved bills** on the POS screen (`F5`) – stock, credit and profit are corrected and logged.
- **Categories & filters** – managed item categories (create / rename / delete, pick or add one right in the item form), filters on Items / Inventory / Reports, and managed **expense categories** with category filter and category reports.
- **Desktop-style UI** – top toolbar, bottom status bar, Desktop or Rounded style, Comfortable or Compact density. **Modern themes** – light/dark and six accent colours. Powered by [ECODES IT SOLUTIONS](https://ecodes.lk).
- **Reports** – profit summary (sales, cost, gross profit, expenses, **net profit**), item profit, daily chart, by cashier, stock value, customer credit. CSV export. Expenses page feeds net profit.
- **Company settings** – name, address, email, contact no., website, **logo upload**, advertisement line and invoice footer printed on every bill.
- **Users** – default login **admin / admin** (change it in Settings). Roles: Administrator, Cashier (cashier can't see cost/profit or admin pages).
- **Backups** – automatic (every N minutes when data changed, at start-up, and on exit) into a folder you choose (default `Documents\EasyPOS-Backups`), keeps the last N, one-click restore.

## Build the Windows installer (.exe)
Windows installer builds must run on Windows (or with Wine).

**Option A – GitHub (no setup):** push, open *Actions → Build POS Windows installer → Run workflow*, download the `EasyPOS-Setup` artifact (`EasyPOS-Setup-1.0.0.exe`).

**Option B – on a Windows PC:** install [Node.js 20+](https://nodejs.org), then
```bash
cd pos-desktop
npm install
npm run dist
```
The installer appears in `pos-desktop/dist/`. It lets the user choose the install folder and creates Desktop/Start-menu shortcuts.

## Build the Mac installer (.dmg)
A Mac installer can only be built on macOS, so GitHub's macOS runner does it: the same workflow produces **`EasyPOS-Mac`** (artifact) containing `EasyPOS-1.0.0-mac-arm64.dmg` (Apple-silicon) and `EasyPOS-1.0.0-mac-x64.dmg` (Intel). On a Mac: `cd pos-desktop && npm install && npm run dist:mac`.

The app is ad-hoc signed, not notarized (no paid Apple Developer account). First launch: right-click the app → **Open**, or run `xattr -cr "/Applications/Easy POS.app"`. On Mac laptops use `Fn`+`F9` etc. for the function keys. Data lives in `~/Library/Application Support/Easy POS/data/`.

## Run for development
```bash
npm install
npm start
npm test      # backend logic tests
```

## Where is my data?
`%APPDATA%\Easy POS\data\pos-data.json` (open it from Settings → Backup). To move to another PC: restore a backup file from Settings → Backup → *Restore from file…*.
