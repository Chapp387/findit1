# Flowcharts

## 1. Reporting an item (lost or found)

```mermaid
flowchart TD
    S([Start]) --> L{Logged in?}
    L -- No --> LG[Redirect to login] --> L
    L -- Yes --> T[/Choose: I lost / I found something/]
    T --> F[/Fill title, category, description,<br/>location, date, contact preference/]
    F --> FT{Found item?}
    FT -- Yes --> FV[/Add hidden verification detail<br/>and where the item is held/]
    FT -- No --> PH
    FV --> PH[/Optional photo/]
    PH --> SUB[Submit form + CSRF token]
    SUB --> V{Fields valid?}
    V -- No --> ERR[Show validation errors,<br/>keep entered values] --> F
    V -- Yes --> UP{Photo chosen?}
    UP -- No --> SAVE
    UP -- Yes --> CHK{"finfo MIME is jpg/png/webp<br/>and size ≤ 2 MB?"}
    CHK -- No --> ERR
    CHK -- Yes --> MV[Save with random file name<br/>in public/uploads] --> SAVE
    SAVE[(INSERT into items<br/>status = open)] --> LOG[(Write activity_log)]
    LOG --> M[Run auto-matching]
    M --> SH[Show item page with<br/>Possible matches]
    SH --> E([End])
```

## 2. Auto-matching (`src/includes/matching.php`)

```mermaid
flowchart TD
    S([Start: item X]) --> Q[Load open/matched items of the OPPOSITE type<br/>reported by other users]
    Q --> LOOP{More candidates?}
    LOOP -- No --> SORT[Sort matches by score, highest first] --> R([Return top N])
    LOOP -- Yes --> C[Take next candidate Y<br/>score = 0]
    C --> CAT{Same category?}
    CAT -- Yes --> C1[score += 40] --> LOC
    CAT -- No --> LOC{Same location?}
    LOC -- Yes --> L1[score += 20] --> KW
    LOC -- No --> KW[Extract keywords from title + description<br/>lower-case, drop stopwords]
    KW --> KW2["shared = common keywords<br/>score += min(30, 10 × shared)"]
    KW2 --> D{"Found 0–14 days<br/>after lost date?"}
    D -- Yes --> D1["score += round(10 − days ÷ 1.5)"] --> TH
    D -- No --> TH{"score ≥ 40?"}
    TH -- Yes --> ADD[Add Y to matches<br/>with score and reasons] --> LOOP
    TH -- No --> LOOP
```

## 3. Claim submission

```mermaid
flowchart TD
    S([Start]) --> V[User opens a found item]
    V --> L{Logged in?}
    L -- No --> LG[Login] --> V
    L -- Yes --> F{User is the finder?}
    F -- Yes --> X1[Message: cannot claim own item] --> E([End])
    F -- No --> ST{"Item status open or matched?"}
    ST -- No --> X2[Message: no longer available] --> E
    ST -- Yes --> P{"User already has a pending /<br/>approved claim on it?"}
    P -- Yes --> X3[Message: claim already submitted] --> E
    P -- No --> FORM[/Describe item, identifying features,<br/>proof, optionally link own lost report/]
    FORM --> VAL{Valid? Linked report is the user's own?}
    VAL -- No --> FORM
    VAL -- Yes --> TX[(Transaction:<br/>INSERT claim pending<br/>found item → matched<br/>linked lost item → matched<br/>activity_log)]
    TX --> MY[Show My Claims: status Pending] --> E
```

## 4. Claim review and collection (Admin)

```mermaid
flowchart TD
    S([Start]) --> Q[Admin opens claims queue]
    Q --> O[Open a pending claim]
    O --> CMP[Compare claimant's answers with the<br/>finder's hidden verification detail<br/>and linked lost report match score]
    CMP --> D{Details match?}
    D -- No --> N[/Write rejection note/]
    N --> REJ[(claim → rejected<br/>item back to open if no other active claims)]
    REJ --> U1[Claimant sees 'Rejected' + note] --> E([End])
    D -- Yes --> AP[(claim → approved<br/>found item → claimed<br/>linked lost item → claimed)]
    AP --> AUTO[(Other pending claims on the item<br/>→ rejected automatically)]
    AUTO --> U2[Claimant sees collection instructions]
    U2 --> PICK{Owner collects item<br/>at Security Office / from finder?}
    PICK -- Not yet --> WAIT[Claim stays approved] --> PICK
    PICK -- Yes --> COL[(claim → collected, collected_at = now<br/>found & lost items → returned)]
    COL --> LOG[(activity_log)] --> E
```
