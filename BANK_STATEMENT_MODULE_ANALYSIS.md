# Bank Statement Module Analysis (Accounting)

## 1. Scope and Entry Point

This document covers only the Bank Statement module under Accounting.

- Module controller: [app/Http/Controllers/Admin/BankStatementController.php](app/Http/Controllers/Admin/BankStatementController.php)
- Module models: [app/Models/BankStatement.php](app/Models/BankStatement.php), [app/Models/BankTransaction.php](app/Models/BankTransaction.php)
- Module views: [resources/views/admin/accounting/bank-statements/index.blade.php](resources/views/admin/accounting/bank-statements/index.blade.php), [resources/views/admin/accounting/bank-statements/create.blade.php](resources/views/admin/accounting/bank-statements/create.blade.php), [resources/views/admin/accounting/bank-statements/preview-import.blade.php](resources/views/admin/accounting/bank-statements/preview-import.blade.php), [resources/views/admin/accounting/bank-statements/show.blade.php](resources/views/admin/accounting/bank-statements/show.blade.php)
- Route definitions: [routes/web.php#L343](routes/web.php#L343)
- Sidebar menu link (Accounting): [resources/views/components/admin-layout.blade.php#L372](resources/views/components/admin-layout.blade.php#L372)

## 2. Access and Permissions

The Bank Statement routes are inside the Accounting route group that is protected by view-accounting permission middleware.

- Accounting middleware group start: [routes/web.php#L312](routes/web.php#L312)
- Bank Statement route block: [routes/web.php#L343](routes/web.php#L343)
- Sidebar visibility is under accounting and journal-entry permissions in layout: [resources/views/components/admin-layout.blade.php#L368](resources/views/components/admin-layout.blade.php#L368)

Implication:

- There is no separate bank-statement-specific permission middleware at route level.
- Anyone with access to the accounting group can execute all bank statement actions unless blocked elsewhere.

## 3. Route Map (Point to Point)

1. List statements: GET /accounting/bank-statements
   - [routes/web.php#L343](routes/web.php#L343)
2. Open create page: GET /accounting/bank-statements/create
   - [routes/web.php#L344](routes/web.php#L344)
3. Download Excel template: GET /accounting/bank-statements/template
   - [routes/web.php#L345](routes/web.php#L345)
4. Store manual statement: POST /accounting/bank-statements
   - [routes/web.php#L346](routes/web.php#L346)
5. Preview uploaded import: POST /accounting/bank-statements/preview-import
   - [routes/web.php#L347](routes/web.php#L347)
6. Confirm import from preview: POST /accounting/bank-statements/confirm-import
   - [routes/web.php#L348](routes/web.php#L348)
7. Show one statement: GET /accounting/bank-statements/{bankStatement}
   - [routes/web.php#L349](routes/web.php#L349)
8. CSV import into existing statement: POST /accounting/bank-statements/{bankStatement}/import-csv
   - [routes/web.php#L350](routes/web.php#L350)
9. Post all pending with contra: POST /accounting/bank-statements/{bankStatement}/post-all
   - [routes/web.php#L351](routes/web.php#L351)
10. Post one transaction: POST /accounting/bank-statements/{bankStatement}/transactions/{transaction}/post
    - [routes/web.php#L352](routes/web.php#L352)
11. Toggle ignore transaction: POST /accounting/bank-statements/{bankStatement}/transactions/{transaction}/ignore
    - [routes/web.php#L353](routes/web.php#L353)
12. Update contra/partner/notes: POST /accounting/bank-statements/{bankStatement}/transactions/{transaction}/update
    - [routes/web.php#L354](routes/web.php#L354)
13. Suggest reconciliation matches (AJAX): GET /accounting/bank-statements/{bankStatement}/transactions/{transaction}/suggest-matches
    - [routes/web.php#L355](routes/web.php#L355)
14. Reconcile transaction: POST /accounting/bank-statements/{bankStatement}/transactions/{transaction}/reconcile
    - [routes/web.php#L356](routes/web.php#L356)
15. Undo reconciliation: POST /accounting/bank-statements/{bankStatement}/transactions/{transaction}/unreconcile
    - [routes/web.php#L357](routes/web.php#L357)

## 4. Data Model and Schema

### 4.1 Bank statements table

- Migration: [database/migrations/2026_04_09_085935_create_bank_statements_table.php](database/migrations/2026_04_09_085935_create_bank_statements_table.php)
- Core fields:
  - bank_account_id (FK)
  - created_by (FK users)
  - reference
  - period_from
  - period_to
  - notes

### 4.2 Bank transactions table

- Base migration: [database/migrations/2026_04_09_085935_create_bank_transactions_table.php](database/migrations/2026_04_09_085935_create_bank_transactions_table.php)
- Base fields include:
  - bank_statement_id (FK)
  - transaction_date
  - description
  - reference
  - amount
  - type enum: debit, credit
  - status enum: pending, posted, ignored
  - contra_account_id (nullable FK)
  - journal_entry_id (nullable FK)
  - partner_type, partner_id
  - notes

### 4.3 Reconciliation extension

- Migration that expands status and adds reconciliation polymorphic fields:
  - [database/migrations/2026_04_10_101907_add_reconciliation_to_bank_transactions_table.php](database/migrations/2026_04_10_101907_add_reconciliation_to_bank_transactions_table.php)
- Added:
  - status now includes reconciled
  - reconciled_payment_type
  - reconciled_payment_id
  - reconciled_at
  - reconciled_by

### 4.4 Expense linkage fields used by this module

- Expense bank reconciliation columns:
  - [database/migrations/2026_04_24_134953_add_bank_reconciliation_to_expenses_table.php](database/migrations/2026_04_24_134953_add_bank_reconciliation_to_expenses_table.php)
- Expense model logic for full/partial reconciliation:
  - [app/Models/Expense.php#L110](app/Models/Expense.php#L110)
  - [app/Models/Expense.php#L128](app/Models/Expense.php#L128)

## 5. Model Responsibilities

### 5.1 BankStatement model

- File: [app/Models/BankStatement.php](app/Models/BankStatement.php)
- Relations:
  - bankAccount
  - createdBy
  - transactions
- Computed counts:
  - pending_count
  - posted_count
  - ignored_count

### 5.2 BankTransaction model

- File: [app/Models/BankTransaction.php](app/Models/BankTransaction.php)
- Relations:
  - bankStatement
  - contraAccount
  - journalEntry
  - reconciledBy
  - reconciledPaymentModel (morph)
- Helper behavior:
  - partner name accessor for display
  - status badge accessor for UI styles
  - type badge accessor for UI styles

## 6. Controller Method Responsibilities (Point to Point)

1. index
   - [app/Http/Controllers/Admin/BankStatementController.php#L20](app/Http/Controllers/Admin/BankStatementController.php#L20)
   - Lists statements with counts and pagination.
2. create
   - [app/Http/Controllers/Admin/BankStatementController.php#L39](app/Http/Controllers/Admin/BankStatementController.php#L39)
   - Loads bank accounts, chart accounts, clients, suppliers for UI forms.
3. downloadTemplate
   - [app/Http/Controllers/Admin/BankStatementController.php#L50](app/Http/Controllers/Admin/BankStatementController.php#L50)
   - Generates XLSX template and instructions sheet via PhpSpreadsheet.
4. store
   - [app/Http/Controllers/Admin/BankStatementController.php#L150](app/Http/Controllers/Admin/BankStatementController.php#L150)
   - Validates manual input, checks overlap warning, creates statement and pending transactions in one DB transaction.
5. show
   - [app/Http/Controllers/Admin/BankStatementController.php#L234](app/Http/Controllers/Admin/BankStatementController.php#L234)
   - Loads statement detail and transactions for summary + paginated table.
6. postTransaction
   - [app/Http/Controllers/Admin/BankStatementController.php#L262](app/Http/Controllers/Admin/BankStatementController.php#L262)
   - Posts one pending transaction into a new JE, marks posted, updates bank account current balance.
7. postAll
   - [app/Http/Controllers/Admin/BankStatementController.php#L343](app/Http/Controllers/Admin/BankStatementController.php#L343)
   - Bulk posts pending transactions with contra accounts and applies net bank balance change once.
8. ignoreTransaction
   - [app/Http/Controllers/Admin/BankStatementController.php#L428](app/Http/Controllers/Admin/BankStatementController.php#L428)
   - Toggles pending and ignored status; blocked for posted and reconciled.
9. updateTransaction
   - [app/Http/Controllers/Admin/BankStatementController.php#L440](app/Http/Controllers/Admin/BankStatementController.php#L440)
   - Updates contra account, partner, notes for non-posted transactions.
10. suggestMatches
    - [app/Http/Controllers/Admin/BankStatementController.php#L466](app/Http/Controllers/Admin/BankStatementController.php#L466)
    - Returns candidate records (invoice payments, supplier payments, expenses, account transfers) based on amount/date heuristics or search.
11. reconcileTransaction
    - [app/Http/Controllers/Admin/BankStatementController.php#L697](app/Http/Controllers/Admin/BankStatementController.php#L697)
    - Links a bank transaction to existing payment/expense/transfer and marks reconciled without creating duplicate JE.
12. unreconcileTransaction
    - [app/Http/Controllers/Admin/BankStatementController.php#L825](app/Http/Controllers/Admin/BankStatementController.php#L825)
    - Reverts reconciled transaction to pending; rolls back expense reconciliation amounts when needed.
13. parseUploadedFile
    - [app/Http/Controllers/Admin/BankStatementController.php#L863](app/Http/Controllers/Admin/BankStatementController.php#L863)
    - Generic parser for CSV/XLSX and detects CRBN format.
14. parseCRBNFormat
    - [app/Http/Controllers/Admin/BankStatementController.php#L993](app/Http/Controllers/Admin/BankStatementController.php#L993)
    - Specialized parser for multi-sheet CRBN statements with continuation lines.
15. previewImport
    - [app/Http/Controllers/Admin/BankStatementController.php#L1117](app/Http/Controllers/Admin/BankStatementController.php#L1117)
    - Parses file, stores parsed rows in session, and shows editable preview page.
16. confirmImport
    - [app/Http/Controllers/Admin/BankStatementController.php#L1161](app/Http/Controllers/Admin/BankStatementController.php#L1161)
    - Persists previewed rows into statement + transactions and clears session.
17. importCsv
    - [app/Http/Controllers/Admin/BankStatementController.php#L1230](app/Http/Controllers/Admin/BankStatementController.php#L1230)
    - Legacy direct CSV import into existing statement, with row-level skip errors.
18. parsePartner
    - [app/Http/Controllers/Admin/BankStatementController.php#L1332](app/Http/Controllers/Admin/BankStatementController.php#L1332)
    - Parses partner payload in the format type:id.

## 7. End-to-End Functional Flows

### 7.1 Statement creation flows

Flow A: Manual entry

1. User opens create page.
2. User fills statement header fields.
3. User enters transaction rows with date, description, debit or credit.
4. Backend validates each row has exactly one non-zero side.
5. System stores statement and pending bank transactions.

Flow B: File upload preview

1. User uploads CSV/XLSX/ODS from create page.
2. Backend parses file, normalizes rows, stores temporary preview data in session.
3. User reviews editable preview table and can remove lines and map COA/partner.
4. Confirm import saves statement and pending transactions to DB.

Flow C: CSV import into existing statement

1. User opens statement details page.
2. User imports CSV through modal.
3. System appends parsed pending transactions unless statement already has posted transactions.

### 7.2 Posting and reconciliation flows

Posting one transaction

1. Pending transaction selected.
2. Contra account required.
3. JE is generated with bank line and contra line.
4. JE is posted.
5. Transaction status set to posted and linked to JE.
6. Bank account current_balance is adjusted.

Posting all

1. Only pending rows with contra account are selected.
2. Each selected row creates and posts a JE.
3. Net balance change is accumulated and applied to bank account in one operation.

Reconcile transaction

1. Transaction is matched to an existing payment/expense/transfer.
2. Transaction status becomes reconciled.
3. Existing JE link is reused.
4. No new JE is created.

Un-reconcile transaction

1. Reconciled row is reset to pending.
2. For expense links, amount_reconciled is decreased and flags may be cleared.

## 8. Matching Logic (Reconciliation Suggestion)

The suggest endpoint applies both automatic heuristics and free-text search.

- Candidate models:
  - InvoicePayment
  - SupplierPayment
  - Expense
  - AccountTransfer
- Default matching basis:
  - Same bank account
  - Amount tolerance about 1 percent
  - Date tolerance about plus/minus 7 days
- Exclusion logic:
  - Already reconciled records are excluded by model-specific rules.
  - Expenses are excluded only when fully reconciled, so partial expense reconciliation is supported.
  - Account transfers are excluded only for already-used side per bank account.

Reference method: [app/Http/Controllers/Admin/BankStatementController.php#L466](app/Http/Controllers/Admin/BankStatementController.php#L466)

## 9. UI/UX Structure in Accounting Section

1. Index page
   - Table of statements with pending and posted counters.
   - Pagination and per-page controls.
   - File: [resources/views/admin/accounting/bank-statements/index.blade.php](resources/views/admin/accounting/bank-statements/index.blade.php)
2. Create page
   - Two modes: upload file and manual entry.
   - Shared statement header synced into both forms.
   - Typeahead for COA and partner fields.
   - File: [resources/views/admin/accounting/bank-statements/create.blade.php](resources/views/admin/accounting/bank-statements/create.blade.php)
3. Preview import page
   - Editable parsed rows before save.
   - Remove rows and assign contra account and partner.
   - File: [resources/views/admin/accounting/bank-statements/preview-import.blade.php](resources/views/admin/accounting/bank-statements/preview-import.blade.php)
4. Statement detail page
   - Summary strip for totals and statuses.
   - Transaction list with actions: post, reconcile, ignore, unreconcile.
   - Modals: post, reconcile, post-all confirm, CSV import.
   - File: [resources/views/admin/accounting/bank-statements/show.blade.php](resources/views/admin/accounting/bank-statements/show.blade.php)

## 10. Validation Rules and Guardrails

Core controls in module:

- Statement period overlap only warns (does not block save).
- Manual row rule: exactly one of debit or credit must be greater than zero.
- postTransaction blocks:
  - wrong statement-transaction pair
  - already posted
  - already reconciled
  - missing contra account
  - bank account missing linked GL account
- postAll posts only pending with contra account.
- ignore toggle cannot affect posted or reconciled rows.
- update transaction blocked for posted rows.
- reconcile blocked for posted or already reconciled rows.
- unreconcile allowed only when status is reconciled.
- importCsv blocked if statement already contains posted rows.

## 11. Accounting Behavior

JE posting behavior in this module:

- For each posted transaction, system creates exactly two JE lines.
- JE source_type is bank_statement.
- JE is created as draft then posted immediately.
- COA balances are updated by JE posting method.
- Bank account current_balance is also updated directly in this module.

Potential accounting implication:

- Both JE posting and direct bank account balance mutation happen. This is intentional in current implementation but should remain consistent with how current_balance is defined in the rest of system.

## 12. Integrations with Other Modules

This module reconciles against:

- Invoice payments
- Supplier payments
- Account transfers
- Expenses

It is also referenced from:

- Expense details page linking to statement reconciliation records: [resources/views/admin/accounting/expenses/show.blade.php#L285](resources/views/admin/accounting/expenses/show.blade.php#L285)
- Cash request details page reconciliation link: [resources/views/admin/accounting/cash-requests/show.blade.php#L256](resources/views/admin/accounting/cash-requests/show.blade.php#L256)

## 13. Observed Gaps and Risks

1. Terminology inconsistency around debit and credit in import template text.
   - Template instructions describe debit as money in and credit as money out in generated spreadsheet guidance.
   - Core transaction semantics in DB/controller comments treat debit as money out and credit as money in.
   - References:
     - Template generation logic: [app/Http/Controllers/Admin/BankStatementController.php#L50](app/Http/Controllers/Admin/BankStatementController.php#L50)
     - Core type comment in migration: [database/migrations/2026_04_09_085935_create_bank_transactions_table.php#L18](database/migrations/2026_04_09_085935_create_bank_transactions_table.php#L18)

2. Route-level granularity is broad.
   - All bank-statement actions are under view-accounting scope, with no separate create/post/reconcile permission checks at route level.
   - Reference: [routes/web.php#L312](routes/web.php#L312)

3. Duplicate protection is soft for statement period overlaps.
   - System warns on overlap but does not prevent saving overlapping periods.
   - References:
     - Manual store overlap warning: [app/Http/Controllers/Admin/BankStatementController.php#L181](app/Http/Controllers/Admin/BankStatementController.php#L181)
     - Confirm import overlap warning: [app/Http/Controllers/Admin/BankStatementController.php#L1178](app/Http/Controllers/Admin/BankStatementController.php#L1178)

4. Multiple import paths can diverge behavior.
   - There is a modern two-step preview import path and a direct CSV import path on statement detail page.
   - This increases maintenance surface and can cause UX differences.

## 14. Current Strengths

1. Good operational safety checks before posting and reconciling.
2. Reconciliation prevents duplicate JE creation by linking to existing records.
3. Supports partial expense reconciliation and proper rollback on unreconcile.
4. Matching logic supports both auto heuristics and manual search.
5. Import workflow allows review before DB write.

## 15. Summary

The Bank Statement module is functionally complete and acts as a bridge between external bank movements and internal accounting records. It supports manual entry, file import with preview, posting to journal entries, and reconciliation against existing payment flows. The main areas to watch are debit/credit wording consistency in template guidance, broad permission scope, and coexistence of two import pathways.
