# Entity Relationship Diagram (ERD)

FindIt database (`database/database.sql`), MySQL 8, InnoDB, utf8mb4.

```mermaid
erDiagram
    USERS ||--o{ ITEMS : "reports"
    USERS ||--o{ CLAIMS : "submits"
    USERS ||--o{ CLAIMS : "reviews (admin)"
    USERS ||--o{ ACTIVITY_LOG : "performs"
    CATEGORIES ||--o{ ITEMS : "classifies"
    LOCATIONS ||--o{ ITEMS : "locates"
    ITEMS ||--o{ CLAIMS : "is claimed in (found item)"
    ITEMS |o--o{ CLAIMS : "is linked as lost report"
    ITEMS |o--o{ ACTIVITY_LOG : "concerns"
    CLAIMS |o--o{ ACTIVITY_LOG : "concerns"

    USERS {
        int id PK
        varchar full_name
        varchar email UK
        varchar phone
        varchar matric_or_staff_no
        enum user_type "student | staff"
        varchar password_hash
        enum role "admin | user"
        timestamp created_at
    }
    CATEGORIES {
        int id PK
        varchar name UK
    }
    LOCATIONS {
        int id PK
        varchar name UK
    }
    ITEMS {
        int id PK
        int user_id FK
        enum type "lost | found"
        varchar title
        text description
        int category_id FK
        int location_id FK
        varchar location_detail
        date event_date
        varchar photo
        varchar contact_preference
        text verification_detail "found only, hidden"
        enum held_at "finder | security_office"
        enum status "open | matched | claimed | returned | closed"
        timestamp created_at
        timestamp updated_at
    }
    CLAIMS {
        int id PK
        int item_id FK "found item"
        int claimant_id FK
        int lost_item_id FK "nullable"
        text description_of_item
        text identifying_features
        text proof_details
        enum status "pending | approved | rejected | collected"
        text admin_note
        int reviewed_by FK "nullable"
        datetime reviewed_at
        datetime collected_at
        timestamp created_at
    }
    ACTIVITY_LOG {
        int id PK
        int user_id FK "nullable"
        varchar action
        int item_id FK "nullable"
        int claim_id FK "nullable"
        timestamp created_at
    }
```

**Referential actions**

| Foreign key | On delete |
|---|---|
| items.user_id → users | CASCADE (deleting a user removes their reports) |
| items.category_id / location_id | RESTRICT (a category/location in use cannot be deleted) |
| claims.item_id → items, claims.claimant_id → users | CASCADE |
| claims.lost_item_id → items, claims.reviewed_by → users | SET NULL |
| activity_log.* | SET NULL (the audit trail is kept) |
