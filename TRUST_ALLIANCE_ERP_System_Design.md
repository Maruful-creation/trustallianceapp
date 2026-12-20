# TRUST ALLIANCE

## Accounting & Investment Fund ERP System --- Complete Requirements and Design

**Document version:** 1.1\
**Prepared:** 10 December 2026\
**Operational start date:** 01 December 2026\
**Currency:** Bangladeshi Taka (BDT)\
**Interface language:** English only\
**Primary deployment target:** Hostinger / cPanel-compatible hosting

------------------------------------------------------------------------

## 1. Executive Summary

TRUST ALLIANCE is a member-based collective investment fund. Members
contribute capital through share purchases. The fund may invest in
lawful business activities and other approved investment opportunities.
The system must provide reliable member records, share ownership, NAV
calculation, double-entry accounting, investment tracking, governance
approvals, withdrawals, reporting, and a complete audit trail.

The ERP must prioritize financial accuracy, transparency, maker-checker
controls, historical data integrity, and controlled approvals. It must
not allow a single user to independently initiate and approve a
sensitive financial transaction.

### 1.1 Core objectives

-   Maintain a verified member register and nominee records.
-   Record member share purchases and calculate ownership.
-   Calculate and preserve approved Net Asset Value (NAV).
-   Maintain a complete double-entry general ledger.
-   Track bank, cash, investments, projects, liabilities, income, and
    expenses.
-   Support constitution-based voting and approval thresholds.
-   Calculate member withdrawal entitlements and settlements.
-   Produce monthly, annual, member-level, and project-level reports.
-   Preserve all posted financial records and audit history.
-   Protect identity documents and confidential financial information.

### 1.2 Important policy update --- deposit deadline and late fee

**The ERP must not implement a monthly deposit deadline or a late-fee
rule.**

-   There is no fixed monthly deposit due date.
-   Members may make monthly share purchases/deposits without a
    25th-of-month deadline.
-   No late fee is charged under any circumstances.
-   Do not create late-fee calculations, late-fee invoices, late-fee
    notifications, late-fee ledger accounts, or late-fee income entries.
-   Do not mark a deposit overdue merely because it was made after a
    particular day of the month.
-   The system may show monthly share-purchase activity and months with
    no purchase for monitoring the six-month inactivity policy.
-   The six-month inactivity rule remains a separate membership-status
    rule; it must not create a late fee or automatic financial penalty.

This policy update supersedes the monthly deadline and BDT 100 late-fee
wording appearing in the earlier constitution text and earlier ERP
draft. The organization should formally approve and record the
corresponding constitutional amendment before treating it as legally
effective.

------------------------------------------------------------------------

## 2. Organization and Constitutional Rules

### 2.1 Organization identity

-   Name: TRUST ALLIANCE
-   Bengali name in source constitution: ট্রাস্ট অ্যালায়েন্স
-   Principle: "Invest together, prosper together."
-   Type: Member-based collective investment fund.
-   Regular share collection and investment operations start: 01
    December 2026.

### 2.2 Membership

A membership application must be reviewed and approved according to the
constitution.

New member inclusion requires: - Management committee verification and
approval. - Consent of at least 75% of existing active members.

Required member information: - Full legal name as per National ID. -
Father's and mother's names. - Date of birth. - Mobile number and email
address. - Profession and workplace. - Present and permanent
addresses. - Member photograph. - National ID front and back. -
Signature. - Initial share quantity. - Nominee information, photograph,
and National ID. - Member undertaking and consent.

The system must retain application, review, voting, approval, rejection,
and status history.

### 2.3 Member rights and responsibilities

Members may: - View permitted financial and investment reports. -
Participate in meetings and submit opinions. - Vote according to the
applicable voting rule. - Receive their eligible share of profits and
assets. - Request withdrawal according to the constitution.

Members must: - Purchase at least one share per month while active,
subject to the approved policy. - Provide correct information and
supporting documents. - Follow the constitution and valid resolutions. -
Protect confidential information and avoid actions against the fund's
interests.

**System treatment:** Record monthly purchase activity. Do not create a
due date, overdue status, or late fee. A month without a purchase is
simply recorded as no purchase. The separate six-month inactivity review
is described in Section 12.

### 2.4 Founder committee

The constitution establishes a permanent Founder Management Committee.
Suggested office roles in the source include: - President - General
Secretary - Treasurer - Publicity and Communications Secretary

The system must distinguish founder status from ordinary membership. A
newly admitted member does not automatically become a founder. Founder
status and committee history must be maintained separately.

Constitutional amendment authority is reserved to founders under the
source constitution, requiring unanimous written founder approval,
subject to applicable law.

### 2.5 Meetings and governance

The ERP must support: - Annual General Meetings (AGM). - General
meetings. - Emergency meetings. - Meeting notices and agendas. -
Attendance. - Minutes and resolutions. - Online meetings and digital
voting. - Evidence of voter identity and voting result. - Administrative
expense approvals.

------------------------------------------------------------------------

## 3. Share Capital Management

### 3.1 Share face value

Initial face value of each share: **BDT 1,000**.

### 3.2 Share purchase rules

-   Each active member is required by the constitution to purchase at
    least one share per month.
-   Members may purchase multiple shares.
-   There is no maximum share quantity.
-   Share quantity is based on paid and approved share purchases.
-   Share purchases after the initial phase use the latest approved NAV
    per share, according to the constitution and approved operating
    policy.
-   Existing and new members purchasing at the same time use the same
    approved NAV.

### 3.3 Share transaction lifecycle

1.  Operator creates a share purchase request.
2.  System selects member and records quantity, applicable price/NAV,
    payment method, and reference.
3.  Evidence of payment is attached.
4.  Authorized checker verifies receipt.
5.  Authorized approver approves the transaction.
6.  System posts the accounting journal and share-register entry.
7.  System generates a unique receipt and updates member holdings.
8.  Member statement and audit log are updated.

A pending or rejected request must not increase share ownership or
posted capital.

### 3.4 Share register

Maintain: - Member ID. - Share transaction ID. - Transaction date. -
Share quantity. - NAV per share applied. - Gross amount. - Payment
reference. - Approval status. - Posted journal ID. - Reversal reference,
if applicable.

Share ownership must be calculated from posted share transactions and
valid reversals, not from editable summary fields.

### 3.5 Fractional shares

The source constitution does not clearly specify whether fractional
shares are permitted. Make this a configurable policy requiring founder
approval. Until approved, the system should default to whole shares
only.

------------------------------------------------------------------------

## 4. Net Asset Value (NAV)

### 4.1 Definition and formula

NAV per share is calculated as:

`NAV per Share = (Total Assets - Total Liabilities) / Total Active Shares`

The organization must define the approved asset valuation policy and the
precise meaning of active shares for NAV purposes.

### 4.2 Assets may include

-   Cash on hand.
-   Bank balances.
-   Investment principal.
-   Project investments.
-   Receivables.
-   Accrued income.
-   Other recognized assets.
-   Approved investment valuation adjustments.

### 4.3 Liabilities may include

-   Accounts payable.
-   Accrued expenses.
-   External investor obligations, where legally and contractually
    classified as liabilities.
-   Taxes payable.
-   Other recognized obligations.

### 4.4 NAV process

1.  Select the valuation date and accounting period.
2.  Close or reconcile relevant cash and bank transactions.
3.  Review project and investment valuations.
4.  Record accrued income, expenses, assets, and liabilities.
5.  Calculate total assets and total liabilities.
6.  Calculate total active shares.
7.  Calculate NAV per share.
8.  Submit the calculation for review.
9.  Obtain Founder Committee approval.
10. Publish and lock the approved NAV version.

### 4.5 NAV controls

-   NAV must be calculated at least monthly, on the last working day,
    subject to the constitution.
-   Approved historical NAV records must be immutable.
-   Corrections require a new version or adjustment record with reason,
    approval, and audit trail.
-   Share purchase pricing must reference a specific approved NAV
    version.
-   Never overwrite an NAV previously used for a completed share
    transaction.
-   Clearly distinguish realized profit, accrued income, and unrealized
    valuation gain/loss.

### 4.6 NAV policy decisions requiring approval

The source does not fully specify: - Which NAV applies to deposits
received on a valuation date. - Treatment of deposits received between
NAV dates. - Whether and when unrealized gains/losses are included. -
Who approves investment valuations. - How fractional share quantities
affect NAV.

These must be finalized by the founders and documented as system
configuration or approved policy.

------------------------------------------------------------------------

## 5. Accounting System

### 5.1 Accounting basis

Implement a true double-entry accounting system. Every posted financial
transaction must have balanced debit and credit totals.

Use `DECIMAL` data types for monetary values. Never use binary
floating-point types for accounting amounts.

### 5.2 Chart of Accounts (starter structure)

  -----------------------------------------------------------------------
  Account group                       Example accounts
  ----------------------------------- -----------------------------------
  Assets                              Cash on Hand, Bank Accounts,
                                      Project Investments, Investment
                                      Assets, Accounts Receivable,
                                      Accrued Income

  Liabilities                         Accounts Payable, Accrued Expenses,
                                      Taxes Payable, External Investor
                                      Payables

  Equity / Fund Capital               Members' Share Capital, Retained
                                      Earnings, Accumulated Fund Surplus,
                                      Emergency Reserve

  Income                              Investment Income, Realized Project
                                      Profit, Bank Interest, Other
                                      Approved Income

  Expenses                            Administration Expense, Bank
                                      Charges, Audit Expense, Investment
                                      Operating Expense, Realized
                                      Investment Loss

  Valuation accounts                  Unrealized Gain, Unrealized Loss,
                                      Investment Impairment
  -----------------------------------------------------------------------

The final chart of accounts must be reviewed and approved by the
organization's accountant. Do not create a Late Fee Income account.

### 5.3 Voucher types

-   Receipt Voucher.
-   Payment Voucher.
-   Journal Voucher.
-   Bank Transfer Voucher.
-   Share Purchase Voucher.
-   Investment Voucher.
-   Investment Income Voucher.
-   Expense Voucher.
-   Withdrawal Settlement Voucher.
-   Reversal Voucher.

Each voucher must have: - Unique number. - Transaction and posting
dates. - Financial year and accounting period. - Debit and credit
lines. - Description and supporting documents. - Created-by and
approved-by users. - Posting status. - Reversal linkage where
applicable.

### 5.4 Sample accounting entries

**Member share purchase**

-   Debit: Bank / Cash
-   Credit: Members' Share Capital

**Membership entry fee (if collected under approved rules)**

-   Debit: Bank / Cash
-   Credit: Membership Fee Income or an approved alternative
    classification.

**Investment made**

-   Debit: Project Investment / Investment Asset
-   Credit: Bank

**Realized investment income received**

-   Debit: Bank / Receivable
-   Credit: Investment Income

**Operating expense paid**

-   Debit: Relevant Expense
-   Credit: Bank / Cash

**Recognized investment valuation loss**

-   Debit: Investment Valuation Loss
-   Credit: Investment Asset / Valuation Allowance

**No late-fee journal is permitted.**

### 5.5 Posting and correction rules

-   Draft vouchers may be edited by authorized users.
-   Posted vouchers cannot be deleted or silently edited.
-   Corrections must use reversal and replacement entries.
-   A posted transaction must retain its original record and audit
    history.
-   Posting must occur within a database transaction.
-   Prevent duplicate posting through idempotency or unique transaction
    references.
-   Closed accounting periods must be locked against ordinary posting.

### 5.6 Financial statements

Generate: - General Ledger. - Trial Balance. - Income and Expenditure
Statement / Profit and Loss Statement. - Balance Sheet. - Cash Flow
Statement. - Statement of Changes in Equity / Fund Capital. - Bank
Reconciliation. - Cash Book. - Member Capital Statement. - Project-wise
Income and Expenditure.

------------------------------------------------------------------------

## 6. Bank and Cash Management

### 6.1 Bank account rules

-   Use a scheduled bank in Bangladesh as required by the constitution.
-   At least two authorized signatories are required for bank
    operations, according to the source constitution.
-   No individual may independently control or use the fund's bank
    account.
-   Personal use of fund money is prohibited.

### 6.2 System functions

-   Multiple bank account register.
-   Cash account register.
-   Deposit and withdrawal recording.
-   Bank transfer recording.
-   Cheque and transaction reference tracking.
-   Bank statement import, where supported.
-   Bank reconciliation.
-   Unpresented cheque and deposit-in-transit tracking.
-   Supporting document upload.
-   Dual approval for sensitive transactions.

------------------------------------------------------------------------

## 7. Investment and Project Management

### 7.1 Permitted investment areas

The constitution identifies possible investment areas including: -
Business activities. - Property. - Stock market and approved financial
instruments. - Bank deposits. - Joint projects. - Other lawful and
approved investments.

### 7.2 Pre-investment requirements

Each proposal should include: - Project name and category. - Proposal
and feasibility report. - Total capital requirement. - Proposed Trust
Alliance contribution. - Expected income and expenses. - Risk
assessment. - Due diligence documents. - Proposed timeline. - Exit
strategy. - Conflict-of-interest declarations. - Approval record.

### 7.3 Project ledger

Maintain separate accounting and performance records for each project: -
Capital invested. - Additional capital. - Income. - Expenses. -
Receivables. - Payables. - Valuation. - Realized profit/loss. -
Unrealized gain/loss. - Distributions. - Exit proceeds.

### 7.4 External project investors

External project investors: - May participate only under an approved
written project agreement. - Do not automatically become Trust Alliance
members. - Do not receive general Trust Alliance voting rights. - Must
have their contribution, return entitlement, risk, exit, and liability
terms documented. - Must be accounted for separately from member share
capital.

If members cannot provide additional project capital, external investor
participation requires the approval threshold prescribed by the
constitution.

------------------------------------------------------------------------

## 8. Profit, Loss, and Emergency Reserve

### 8.1 Profit calculation

Calculate net profit only after recognizing relevant: - Operating
expenses. - Investment expenses. - Accrued liabilities. - Taxes and
statutory obligations. - Recognized losses and impairment.

Clearly separate realized profit from unrealized valuation movements.

### 8.2 Profit allocation

The constitution permits profit to be retained, reinvested, or
distributed subject to approval. The allocation method and record date
must be approved and documented.

The source does not fully define whether allocation is based on daily
weighted average shares, period-end shares, or another method. Do not
silently assume a method; make it configurable after formal approval.

### 8.3 Loss treatment

-   Investment losses affect fund value and NAV.
-   Members are not required to contribute additional capital beyond
    their investment unless they separately accept a guarantee or
    obligation.
-   Record losses transparently by project and accounting period.

### 8.4 Emergency reserve

The constitution requires an emergency reserve of at least 10% of net
assets.

-   Reserve use requires approval by at least 75% of active members and
    75% of active shares.
-   The system must track reserve appropriations and use separately.
-   Reserve replenishment must be tracked.
-   Do not incorrectly treat an equity reserve as a separate asset. Keep
    the underlying cash/investment asset classification distinct from
    the equity appropriation.

------------------------------------------------------------------------

## 9. Voting and Approval Workflow

### 9.1 Voting models

**General and administrative decisions** - One active member = one vote.

**Financial and investment decisions** - One active share = one vote.

### 9.2 Important financial decisions

The constitution requires dual approval for important financial
decisions: - At least 75% of active members. - At least 75% of active
shares.

The denominator is the total active membership and total active shares,
not merely meeting attendees.

Examples include: - Investments. - Purchase or sale of assets. -
Loans. - External investors. - Use of emergency reserve. - Large
transfers. - Asset sale or liability assumption. - Profit
distribution. - Major investment policy changes.

### 9.3 Approval workflow

1.  User creates an approval request.
2.  Request includes amount, purpose, documents, risk, and affected
    project/account.
3.  System identifies required approval type.
4.  Eligible members receive notification.
5.  Votes are recorded with member identity, timestamp, choice, and
    evidence.
6.  System calculates member-vote and share-vote thresholds
    independently.
7.  Approval result is locked and stored.
8.  Authorized operator executes the approved transaction.
9.  Auditor can inspect request, votes, approvals, and execution.

### 9.4 Permission controls

-   Super Admin must not bypass constitutional financial approvals.
-   No user may approve their own sensitive request if maker-checker
    separation applies.
-   Conflicted members must disclose conflicts and may be required to
    abstain.
-   Record abstentions and ineligible votes separately.
-   Voting eligibility must be snapshotted for each voting session.

------------------------------------------------------------------------

## 10. Member Withdrawal and Settlement

### 10.1 Withdrawal request

The constitution requires three months' written notice.

Capture: - Request date. - Notice effective date. - Requested exit
date. - Member share balance. - Outstanding dues and obligations. -
Applicable NAV and version. - Review and approval status.

### 10.2 Withdrawal valuation

Calculate the member's entitlement using: - Applicable approved NAV. -
Eligible share quantity. - Outstanding dues. - Other legally valid
liabilities or adjustments. - Constitutionally permitted deductions.

### 10.3 Profit deduction

The constitution specifies a 10% deduction from the positive profit
portion only: - Apply 10% only to a positive profit component. - No
deduction where there is no positive profit. - Avoid double deduction. -
Show the calculation transparently on the settlement statement.

### 10.4 Refund timeline and liquidity

The source allows up to 90 days after the notice period for refund,
subject to investment liquidity. The fund should not be forced to sell
investments at a loss solely to meet a withdrawal request.

### 10.5 Settlement process

1.  Receive written withdrawal request.
2.  Verify member identity and share register.
3.  Confirm notice period.
4.  Calculate provisional entitlement.
5.  Reconcile dues and liabilities.
6.  Obtain required approvals.
7.  Schedule payment subject to liquidity.
8.  Make payment and record voucher.
9.  Update member status and share register.
10. Issue final settlement statement.

------------------------------------------------------------------------

## 11. Nominee and Inheritance Management

Support: - One or multiple nominees. - Nominee allocation percentages
totaling 100%. - Nominee identity and contact details. - Nominee
document storage. - Nominee changes with effective dates and approval. -
Member death notification. - Inheritance claim records. - Legal document
review. - Settlement approval and payment history.

The system must not automatically assume that a nominee record overrides
applicable inheritance law. Final settlement must follow valid legal
documents and applicable law.

------------------------------------------------------------------------

## 12. Inactivity and Member Status

The constitution defines a member as inactive after six consecutive
months without the minimum share purchase.

System requirements: - Track each calendar month's share-purchase
activity. - Show consecutive months without a purchase. - Trigger an
inactivity review after six consecutive months. - Notify authorized
committee users. - Record notice, response, committee decision, and
effective date. - Do not automatically cancel existing shares. - Do not
apply a late fee or financial penalty. - Do not automatically remove
voting rights unless the committee's decision and constitutionally valid
policy authorize it. - Preserve full member status history.

------------------------------------------------------------------------

## 13. Reports and Dashboard

### 13.1 Executive dashboard

Show: - Total members. - Active and inactive members. - Total
issued/owned shares. - Latest approved NAV. - Total assets and
liabilities. - Bank and cash balances. - Total investment portfolio. -
Current-period income and expenses. - Realized profit/loss. - Emergency
reserve balance. - Pending approvals. - Pending deposits and share
requests. - Withdrawal requests. - Project performance.

### 13.2 Member reports

-   Member register.
-   Member profile and KYC status.
-   Member share statement.
-   Monthly share-purchase activity.
-   Six-month inactivity review list.
-   Member contribution history.
-   Nominee register.
-   Withdrawal and settlement statement.

### 13.3 Financial reports

-   Receipt and payment register.
-   Cash book.
-   Bank book.
-   Bank reconciliation.
-   General Ledger.
-   Trial Balance.
-   Income Statement.
-   Balance Sheet.
-   Cash Flow Statement.
-   Changes in Equity.
-   NAV calculation and history.
-   Reserve movement report.
-   Audit trail.

### 13.4 Investment reports

-   Investment portfolio.
-   Project-wise capital.
-   Project-wise income and expenses.
-   Project profitability.
-   Investment valuation.
-   External investor register.
-   External investor settlement.
-   Risk and maturity report.

### 13.5 Governance reports

-   Meeting register.
-   Meeting minutes.
-   Voting results.
-   Approval history.
-   Founder committee register.
-   Constitutional version history.

Reports should support PDF, Excel, and CSV export with role-based
access.

------------------------------------------------------------------------

## 14. User Roles and Permissions

Suggested roles:

  -----------------------------------------------------------------------
  Role                                Main access
  ----------------------------------- -----------------------------------
  Super Admin                         System configuration and user
                                      administration; cannot bypass
                                      financial approvals

  Founder / Committee                 Governance, membership approvals,
                                      NAV approval, investment and
                                      financial approvals

  Treasurer                           Bank, cash, receipts, payments,
                                      accounting review

  Accountant                          Vouchers, journals, ledgers,
                                      reconciliations, financial
                                      statements

  Operator                            Draft member, deposit, share, and
                                      project records

  Auditor                             Read-only financial, approval, and
                                      audit access

  Member                              Own profile, own share statement,
                                      permitted reports, voting, notices
  -----------------------------------------------------------------------

Use granular permissions for view, create, edit draft, submit, approve,
post, reverse, export, and administer.

------------------------------------------------------------------------

## 15. Database Design

Use normalized relational tables with foreign keys, indexes, unique
constraints, and transaction-safe posting.

### 15.1 Authentication and security

-   `users`
-   `roles`
-   `permissions`
-   `user_roles`
-   `role_permissions`
-   `login_logs`
-   `activity_logs`
-   `password_resets`
-   `user_sessions`

### 15.2 Members and KYC

-   `members`
-   `member_documents`
-   `member_nominees`
-   `member_addresses`
-   `membership_applications`
-   `membership_approvals`
-   `member_status_history`

### 15.3 Shares and NAV

-   `share_classes`
-   `share_register`
-   `share_transactions`
-   `share_issues`
-   `share_certificates`
-   `monthly_share_activity`
-   `nav_records`
-   `nav_valuations`
-   `nav_approvals`

Do not create `late_fee_records` or a late-fee ledger table.

### 15.4 Accounting

-   `accounts`
-   `fiscal_years`
-   `accounting_periods`
-   `journal_entries`
-   `journal_entry_lines`
-   `vouchers`
-   `voucher_attachments`
-   `ledger_balances`
-   `cost_centers`
-   `bank_accounts`
-   `bank_transactions`
-   `bank_reconciliations`
-   `cash_transactions`
-   `transaction_reversals`

### 15.5 Projects and investments

-   `projects`
-   `project_proposals`
-   `project_investments`
-   `project_transactions`
-   `project_valuations`
-   `project_documents`
-   `external_investors`
-   `external_investments`
-   `project_profit_allocations`

### 15.6 Governance and voting

-   `founder_members`
-   `committee_members`
-   `meetings`
-   `meeting_agendas`
-   `meeting_attendance`
-   `meeting_minutes`
-   `voting_sessions`
-   `votes`
-   `approval_requests`
-   `approval_actions`
-   `constitution_versions`

### 15.7 Profit, reserve, and withdrawal

-   `profit_periods`
-   `profit_allocations`
-   `reserve_funds`
-   `reserve_transactions`
-   `withdrawal_requests`
-   `withdrawal_valuations`
-   `withdrawal_settlements`
-   `member_payments`
-   `inheritance_claims`

### 15.8 System records

-   `system_settings`
-   `notifications`
-   `report_logs`
-   `document_files`
-   `audit_logs`

### 15.9 Database standards

-   Use InnoDB.
-   Use `DECIMAL(20,4)` or a reviewed precision standard for monetary
    and unit values.
-   Use foreign keys and appropriate indexes.
-   Use unique constraints for voucher numbers, receipt numbers, and
    transaction references.
-   Store dates consistently and display them in the configured local
    timezone.
-   Store document files outside publicly accessible directories.
-   Encrypt sensitive identity data where appropriate.
-   Use database transactions for posting and approval execution.
-   Preserve historical NAV and ownership calculations.
-   Use status fields and reversal records rather than destructive
    deletion.

------------------------------------------------------------------------

## 16. Security, Audit, and Internal Controls

-   Passwords must be securely hashed.
-   Enforce role-based access control.
-   Protect against SQL injection, XSS, CSRF, session fixation, and
    unauthorized file access.
-   Apply secure session expiry and logout.
-   Use maker-checker approval for sensitive financial workflows.
-   Log login, logout, create, update, approval, rejection, posting,
    reversal, export, and permission changes.
-   Do not allow posted vouchers or approved NAV records to be silently
    modified.
-   Restrict NID and nominee documents to authorized roles.
-   Use encrypted backups and test restoration.
-   Maintain separate production and test environments.
-   Record user, timestamp, IP/device metadata where lawful and
    appropriate.
-   Do not expose confidential member data in public reports.

------------------------------------------------------------------------

## 17. Technology Architecture

### 17.1 Recommended stack

-   Backend: PHP 8.3+ with Laravel.
-   Database: MySQL 8 or compatible MariaDB.
-   Frontend: Bootstrap 5, HTML, CSS, JavaScript.
-   Charts: Chart.js.
-   PDF: DomPDF or an equivalent maintained library.
-   Excel: PhpSpreadsheet.
-   Authentication: Laravel authentication and authorization policies.
-   Hosting: Hostinger or compatible cPanel hosting.

A Laravel monolith is recommended for the first release because it is
practical to deploy and maintain on conventional hosting. Keep business
logic in services and domain modules so that integrations can be added
later.

### 17.2 Application layers

1.  Presentation layer --- dashboards, forms, tables, reports.
2.  Application layer --- workflows, approvals, posting, calculations.
3.  Domain layer --- share rules, NAV, accounting, voting, withdrawal
    rules.
4.  Data layer --- repositories/models and database transactions.
5.  Infrastructure layer --- file storage, email/SMS, backups, PDF/Excel
    exports.

### 17.3 English-only interface

All visible UI must be English: - Navigation and dashboards. - Forms and
validation. - Receipts and vouchers. - Reports and statements. -
Notifications and email templates. - Error messages and help text. -
Admin and member portals.

Do not include a Bangla language switcher or bilingual UI.

------------------------------------------------------------------------

## 18. Automation and Scheduled Jobs

Permitted automations: - Generate application and member IDs. - Generate
receipt, voucher, and transaction numbers. - Update member share
holdings after approved posting. - Notify users about pending
approvals. - Generate monthly share activity reports. - Identify six
consecutive months without a share purchase for inactivity review. -
Calculate monthly NAV drafts. - Notify approvers when NAV is ready. -
Lock and publish NAV after approval. - Remind committee users about
pending withdrawal requests. - Generate monthly and annual financial
reports.

**Prohibited automations:** - No 25th-of-month deposit deadline. - No
overdue-deposit classification based on a fixed monthly date. - No
late-fee calculation or posting. - No automatic penalty for missing a
monthly purchase.

------------------------------------------------------------------------

## 19. MVP Delivery Plan

### Phase 1 --- Core foundation

-   Login and role permissions.
-   Member registration and KYC.
-   Member approval workflow.
-   Share register and share purchase.
-   Receipt generation.
-   Basic double-entry accounting.
-   Bank and cash accounts.
-   Audit logs.

### Phase 2 --- NAV and governance

-   NAV calculation.
-   NAV review and founder approval.
-   NAV history and locking.
-   Meeting management.
-   Member voting.
-   Dual threshold approvals.

### Phase 3 --- Investments and reporting

-   Project and investment register.
-   Project-wise ledger and performance.
-   External investor records.
-   Profit/loss and emergency reserve.
-   Financial statements.
-   PDF/Excel/CSV reports.

### Phase 4 --- Withdrawal and advanced controls

-   Withdrawal requests.
-   NAV-based settlement.
-   10% positive-profit deduction.
-   Nominee and inheritance workflow.
-   Inactivity review.
-   Advanced audit and compliance reports.

------------------------------------------------------------------------

## 20. Acceptance Criteria

The system is not ready for production until all the following are
verified:

1.  A member can be registered, reviewed, approved, and assigned a
    unique member ID.
2.  A share purchase remains pending until payment verification and
    approval.
3.  Approved share purchases update the share register and post balanced
    journals.
4.  No monthly deposit deadline exists in the application.
5.  No late-fee field, rule, account, calculation, voucher, or
    notification exists.
6.  Six months without share purchases triggers an inactivity review,
    not a late fee.
7.  NAV calculation reconciles to assets, liabilities, and active
    shares.
8.  Approved NAV history cannot be overwritten.
9.  All posted journal entries balance.
10. Posted vouchers cannot be deleted or silently edited.
11. Bank reconciliation can be completed and reviewed.
12. Voting thresholds use total eligible active members and total
    eligible active shares.
13. Important financial approvals require both thresholds where the
    constitution says so.
14. Withdrawal calculation applies the 10% deduction only to positive
    profit.
15. User permissions prevent unauthorized access to identity and
    financial records.
16. Audit logs show who performed each sensitive action.
17. Financial reports reconcile to the general ledger.
18. Backup and restore procedures are tested.

------------------------------------------------------------------------

## 21. Decisions Requiring Formal Approval

The source constitution does not fully resolve the following
implementation details. Record a formal founder resolution before
enabling them:

-   Whether fractional shares are permitted.
-   Exact NAV pricing rule for deposits received between monthly NAV
    dates.
-   Whether unrealized gains/losses are included in NAV and who approves
    valuations.
-   Profit allocation basis and record date.
-   Definition of active members and active shares for each voting type.
-   Whether inactive status changes voting eligibility and through what
    approval.
-   Applicable NAV date if withdrawal payment is delayed.
-   Accounting treatment and liquidity controls for the emergency
    reserve.
-   External project investor accounting classification and
    project-level segregation.
-   Monetary threshold for additional maker-checker approval, if any.
-   Final legal structure, registration, tax treatment, and regulatory
    permissions.

------------------------------------------------------------------------

## 22. Legal and Professional Review

The constitution states that TRUST ALLIANCE must comply with the laws of
Bangladesh, tax and financial rules, and applicable regulatory
requirements. Before accepting funds or soliciting external investment,
obtain Bangladesh legal and accounting advice on the appropriate entity
structure, registration, banking arrangements, tax obligations,
investment permissions, member rights, and enforceability of the
constitution.

This technical specification is not a legal opinion and does not itself
establish regulatory authorization.

------------------------------------------------------------------------

# 23. Master AI Development Prompt

Copy the following prompt into an AI coding assistant or software
development agent to build the application.

> You are a senior ERP architect, Laravel engineer, database designer,
> and financial systems analyst. Build a production-ready, secure,
> English-only accounting and investment fund ERP for **TRUST
> ALLIANCE**, based on this complete requirements document.
>
> ## Mandatory technology
>
> -   PHP 8.3+ and Laravel.
> -   MySQL 8 or compatible MariaDB.
> -   Bootstrap 5, HTML, CSS, and JavaScript.
> -   Chart.js for dashboards.
> -   DomPDF for PDF output.
> -   PhpSpreadsheet for Excel output.
> -   Deployable on Hostinger or compatible cPanel hosting.
>
> ## Required modules
>
> 1.  Authentication, user management, roles, and granular permissions.
> 2.  Member registration, KYC documents, nominee records, approval, and
>     status history.
> 3.  Share classes, share purchases, payment verification, share
>     register, and certificates.
> 4.  NAV calculation, valuation review, founder approval, historical
>     versions, and locking.
> 5.  Double-entry accounting, chart of accounts, vouchers, journal
>     entries, general ledger, trial balance, and financial statements.
> 6.  Bank accounts, cash management, bank transactions, and
>     reconciliation.
> 7.  Project proposals, investments, project ledgers, valuations, and
>     external project investors.
> 8.  Profit/loss, emergency reserve, and allocation approvals.
> 9.  Meeting management, member voting, dual-threshold approvals, and
>     founder committee records.
> 10. Member inactivity review, withdrawal, NAV-based settlement,
>     nominees, and inheritance claims.
> 11. Dashboard, notifications, audit trail, PDF/Excel/CSV reporting,
>     backup, and deployment tools.
>
> ## Mandatory business rules
>
> -   Initial share face value is BDT 1,000.
> -   Regular operations start on 01 December 2026.
> -   Active members are constitutionally expected to purchase at least
>     one share per month; multiple shares are allowed and there is no
>     maximum.
> -   New member inclusion requires at least 75% consent of existing
>     active members, as specified by the constitution.
> -   New member entry fee is BDT 200 if this fee is confirmed in the
>     approved policy.
> -   Share purchase pricing uses the latest approved NAV according to
>     the approved pricing policy.
> -   NAV formula: (Total Assets - Total Liabilities) / Total Active
>     Shares.
> -   Monthly NAV is reviewed and approved by the Founder Committee;
>     preserve immutable historical versions.
> -   Important financial decisions require at least 75% of active
>     members AND at least 75% of active shares, using the total
>     eligible population as denominator.
> -   General/administrative voting: one active member, one vote.
> -   Financial/investment voting: one active share, one vote.
> -   Emergency reserve minimum is 10% of net assets; reserve use
>     requires both 75% thresholds.
> -   Member withdrawal requires three months' written notice; refund
>     may take up to 90 days after notice, subject to liquidity.
> -   Withdrawal deduction is 10% of the positive profit portion only;
>     do not deduct when there is no positive profit.
> -   Six consecutive months without minimum share purchase triggers an
>     inactivity review. It does not automatically cancel shares.
> -   External project investors do not automatically become members or
>     receive general voting rights.
> -   At least two authorized bank signatories are required under the
>     constitution.
>
> ## Critical policy override: no monthly deadline and no late fee
>
> -   Do not implement a monthly deposit deadline.
> -   Do not use the former 25th-of-month deadline.
> -   Do not implement a late fee, including the former BDT 100 amount.
> -   Do not create late-fee accounts, tables, calculations, invoices,
>     notifications, or journal entries.
> -   A month with no share purchase is recorded only as activity
>     history and may contribute to the separate six-month inactivity
>     review.
>
> ## Accounting integrity
>
> -   Use double-entry accounting.
> -   Use DECIMAL for monetary values.
> -   Posted entries must balance.
> -   Posted vouchers cannot be deleted or silently edited.
> -   Correct posted transactions using reversal and replacement
>     entries.
> -   Use database transactions for all financial posting.
> -   Preserve the source transaction, approval evidence, and audit
>     trail.
> -   Separate realized profit, accrued income, and unrealized valuation
>     changes.
>
> ## Security and governance
>
> -   Enforce role-based access and maker-checker separation.
> -   Super Admin cannot bypass constitutional approvals.
> -   Auditor role is read-only.
> -   Protect NID and nominee documents.
> -   Apply password hashing, CSRF protection, XSS prevention, SQL
>     injection protection, secure sessions, file validation, and backup
>     controls.
> -   Log all sensitive actions.
>
> ## Development instructions
>
> 1.  First produce a system architecture, ERD, database schema, and
>     module dependency map.
> 2.  Then create migrations, models, relationships, seeders, and test
>     data.
> 3.  Implement authentication and authorization before financial
>     modules.
> 4.  Implement the accounting engine before reports or investment
>     profit calculations.
> 5.  Implement share register and NAV with automated unit tests.
> 6.  Implement approvals and voting with tests for exact threshold
>     calculations.
> 7.  Implement reports only from verified ledger and transaction data.
> 8.  Provide installation instructions, `.env.example`, migration and
>     seeding commands, storage configuration, backup instructions, and
>     cPanel deployment guide.
> 9.  Include automated tests for financial calculations, posting,
>     reversals, permissions, NAV locking, voting, and withdrawal
>     calculations.
> 10. Do not use fake data in production. Clearly label demo data.
>
> Deliver a working application incrementally. Do not claim a module is
> complete until its database, validation, authorization, audit trail,
> user interface, and tests are implemented. If a constitutional policy
> is unclear, mark it as requiring founder approval instead of inventing
> a rule.

------------------------------------------------------------------------

## Appendix A --- Core Formula Reference

**NAV per share**

`(Total Assets - Total Liabilities) / Total Active Shares`

**Member share ownership**

`Sum of approved share quantities - valid reversed share quantities`

**Member gross NAV value**

`Eligible member shares × applicable approved NAV per share`

**Withdrawal positive-profit component**

`max(0, gross withdrawal value - applicable contributed capital basis)`

**Withdrawal deduction**

`10% × positive-profit component`

**Withdrawal net amount**

`Gross withdrawal value - withdrawal deduction - valid outstanding dues/liabilities`

**Important financial approval**

-   Member threshold: `Yes votes / Total eligible active members >= 75%`
-   Share threshold:
    `Yes share votes / Total eligible active shares >= 75%`

The exact calculation basis and treatment of abstentions must be
confirmed in approved governance policy.

------------------------------------------------------------------------

## Appendix B --- Implementation Notes

-   Keep constitution-derived rules, founder-approved policy settings,
    and software recommendations visibly distinct in the admin
    configuration.
-   Store the constitution version and the resolution that authorized
    each policy change.
-   Do not hard-code uncertain rules into application logic.
-   Use configuration only for rules that have been formally approved.
-   Preserve historical settings so prior transactions can be
    reconstructed using the rules effective at that time.
