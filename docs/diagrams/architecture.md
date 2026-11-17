# System Architecture

FindIt uses a classic three-tier architecture: browser (presentation), PHP on Apache (application logic)
and MySQL (data). The same code runs on Docker, on a Dokploy server behind Traefik, or on XAMPP/WAMP.

## Logical architecture

```mermaid
flowchart TB
    subgraph Client["Presentation tier – web browser"]
        B["HTML pages + style.css<br/>small vanilla JS (photo preview, confirm)"]
    end

    subgraph App["Application tier – Apache + PHP 8.2"]
        direction TB
        PUB["public/*.php & public/admin/*.php<br/>(one script per page)"]
        INIT["src/init.php<br/>secure session • CSRF check on every POST"]
        subgraph INC["src/includes/"]
            AUTH["auth.php<br/>login, require_login, require_admin"]
            HELP["helpers.php<br/>e(), flash, redirect, uploads, dates"]
            MATCH["matching.php<br/>auto-matching score"]
            DBP["db.php<br/>PDO singleton, prepared statements"]
            TPL["header.php / footer.php"]
        end
        UPL[("public/uploads/<br/>item photos – no script execution")]
    end

    subgraph Data["Data tier – MySQL 8"]
        DB[("findit database<br/>users • items • claims<br/>categories • locations • activity_log")]
    end

    B -- "HTTP(S) GET / POST" --> PUB
    PUB --> INIT --> INC
    DBP -- "PDO (TCP 3306)" --> DB
    HELP -- "move_uploaded_file" --> UPL
    PUB -- "HTML response" --> B
```

## Deployment architecture (Dokploy / Docker)

```mermaid
flowchart LR
    User(["Browser"]) -- "HTTPS :443<br/>findit.example.com" --> T["Traefik<br/>(managed by Dokploy,<br/>Let's Encrypt TLS)"]
    subgraph Compose["docker-compose.prod.yml"]
        APP["app<br/>php:8.2-apache<br/>port 80 (internal)"]
        DBC["db<br/>mysql:8.0<br/>healthcheck"]
        V1[("volume: uploads")]
        V2[("volume: db_data")]
    end
    T -- "HTTP :80" --> APP
    APP -- "DB_HOST=db:3306" --> DBC
    APP --- V1
    DBC --- V2
    SQL["database/database.sql"] -. "first start:<br/>/docker-entrypoint-initdb.d" .-> DBC
```

For local development `docker-compose.yml` adds phpMyAdmin on port 8081 and publishes the app on port 8080.
On XAMPP, Apache serves `htdocs/findit/public/` and connects to the local MySQL with the defaults in `src/config.php`.
