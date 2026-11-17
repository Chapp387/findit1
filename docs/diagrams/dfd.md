# Data Flow Diagrams

## Level 0 – Context diagram

The whole FindIt system is a single process exchanging data with its external entities.

```mermaid
flowchart LR
    U[/"User<br/>(student / staff)"/]
    A[/"Admin<br/>(Security Office)"/]
    P(("0<br/>FindIt<br/>Lost & Found<br/>System"))

    U -- "registration & login details" --> P
    U -- "lost / found reports, photos" --> P
    U -- "search filters" --> P
    U -- "claims (description, features, proof)" --> P
    P -- "search results, item details" --> U
    P -- "possible matches" --> U
    P -- "claim status & collection instructions" --> U

    A -- "login details" --> P
    A -- "claim decisions, notes" --> P
    A -- "item status changes, handed-in items" --> P
    A -- "user roles, categories, locations" --> P
    P -- "claims with hidden verification detail" --> A
    P -- "statistics & activity log" --> A
```

## Level 1 – Main processes and data stores

```mermaid
flowchart TB
    U[/"User"/]
    A[/"Admin"/]

    P1(("1.0<br/>Manage<br/>accounts"))
    P2(("2.0<br/>Report<br/>items"))
    P3(("3.0<br/>Search &<br/>browse"))
    P4(("4.0<br/>Auto-match<br/>items"))
    P5(("5.0<br/>Submit<br/>claim"))
    P6(("6.0<br/>Review &<br/>release claim"))
    P7(("7.0<br/>Administer<br/>system"))

    D1[("D1 users")]
    D2[("D2 items")]
    D3[("D3 claims")]
    D4[("D4 categories / locations")]
    D5[("D5 activity_log")]
    D6[("D6 uploads folder")]

    U -- "details, password" --> P1
    P1 -- "new / updated user" --> D1
    D1 -- "password hash" --> P1
    P1 -- "session" --> U

    U -- "lost / found report, photo" --> P2
    D4 -- "category & location lists" --> P2
    P2 -- "item record" --> D2
    P2 -- "photo file" --> D6
    P2 -- "action" --> D5

    U -- "keyword & filters" --> P3
    D2 -- "matching items (public fields)" --> P3
    P3 -- "result list" --> U

    D2 -- "new item + open opposite-type items" --> P4
    P4 -- "scored possible matches" --> U

    U -- "claim details" --> P5
    D2 -- "found item status" --> P5
    P5 -- "pending claim" --> D3
    P5 -- "status = matched" --> D2
    P5 -- "action" --> D5

    D3 -- "pending claims" --> P6
    D2 -- "verification_detail" --> P6
    P6 -- "claim + hidden detail" --> A
    A -- "approve / reject / collected" --> P6
    P6 -- "claim status" --> D3
    P6 -- "claimed / returned" --> D2
    P6 -- "action" --> D5
    P6 -- "decision & instructions" --> U

    A -- "roles, lookups, item edits" --> P7
    P7 --> D1
    P7 --> D2
    P7 --> D4
    D5 -- "audit trail, statistics" --> P7
    P7 -- "dashboard" --> A
```
