# Entity Relationship Diagram — FinQuest Kids (MVP v1.0)

## 1. Identity, Family & Player

```mermaid
erDiagram
    users ||--o{ family_members : "has"
    families ||--o{ family_members : "contains"
    users ||--o| player_profiles : "plays as (child)"
    families ||--o{ player_profiles : "owns"
    families ||--o{ user_consents : "records"
    users ||--o{ user_consents : "grants (parent)"
    users ||--o{ audit_logs : "acts in"
    users ||--o{ notifications : "receives"

    users {
        bigint id PK
        string name
        string email UK "nullable for child"
        string password
        enum platform_role "user, admin"
        timestamp email_verified_at
        enum status
    }
    families {
        bigint id PK
        string name
        string slug UK
        string family_code UK
        bigint created_by FK
        string timezone
        enum status
    }
    family_members {
        bigint id PK
        bigint family_id FK
        bigint user_id FK
        enum role "parent, child"
        enum status
        timestamp joined_at
    }
    player_profiles {
        bigint id PK
        bigint family_id FK
        bigint user_id FK, UK
        string login_username
        string display_name
        string avatar_key
        bigint total_xp
        int current_level
        enum status
    }
```

## 2. Finance & Allowance (Double-Entry Ledger)

```mermaid
erDiagram
    player_profiles ||--|| wallets : "owns"
    player_profiles ||--|| savings_accounts : "owns"
    player_profiles ||--o{ deposits : "opens"
    financial_accounts ||--o| wallets : "backs"
    financial_accounts ||--o| savings_accounts : "backs"
    financial_accounts ||--o| deposits : "backs"
    financial_transactions ||--|{ journal_entries : "contains"
    financial_accounts ||--o{ journal_entries : "referenced by"
    financial_transactions ||--o| transaction_reversals : "reversed by"
    savings_accounts ||--o{ interest_accruals : "earns"
    player_profiles ||--o{ allowance_schedules : "scheduled for"
    allowance_schedules ||--o{ allowance_payments : "generates"
    financial_transactions ||--o| allowance_payments : "posts"

    financial_accounts {
        bigint id PK
        bigint family_id FK "nullable for system"
        string account_code UK
        enum account_type
        enum normal_balance
    }
    financial_transactions {
        bigint id PK
        bigint family_id FK
        string transaction_number UK
        string transaction_type
        string idempotency_key UK
        enum status
        timestamp occurred_at
    }
    journal_entries {
        bigint id PK
        bigint financial_transaction_id FK
        bigint financial_account_id FK
        enum entry_type "debit, credit"
        bigint amount
    }
    savings_accounts {
        bigint id PK
        bigint player_id FK, UK
        decimal interest_rate
        timestamp last_accrued_at
        decimal fractional_interest_remainder
        bigint cached_balance
    }
    deposits {
        bigint id PK
        bigint player_id FK
        bigint principal_amount
        decimal annual_interest_rate
        int tenor_days
        timestamp maturity_at
        bigint projected_interest
        bigint actual_interest
        enum status
    }
```

## 3. Learning, Gamification & Leaderboard

```mermaid
erDiagram
    learning_categories ||--o{ learning_modules : "groups"
    learning_modules ||--o{ learning_lessons : "contains"
    learning_modules ||--o{ quizzes : "evaluates"
    quizzes ||--o{ quiz_questions : "asks"
    player_profiles ||--o{ learning_progress : "tracks"
    learning_lessons ||--o{ learning_progress : "measured by"
    player_profiles ||--o{ quiz_attempts : "submits"
    quiz_attempts ||--o{ quiz_answers : "records"
    player_profiles ||--o{ xp_transactions : "earns"
    quests ||--o{ player_quests : "instantiated as"
    player_profiles ||--o{ player_quests : "completes"
    achievements ||--o{ player_achievements : "awarded as"
    player_profiles ||--o{ player_achievements : "unlocks"
    leaderboard_categories ||--o{ leaderboard_snapshots : "snapshots"
    leaderboard_snapshots ||--o{ leaderboard_entries : "ranks"
    player_profiles ||--o{ leaderboard_entries : "appears in"
```
