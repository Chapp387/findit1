# Use Case Diagram

Actors: **Visitor** (not logged in), **User** (student or staff) and **Admin** (Security Office).
An Admin is also a User, and a User can do everything a Visitor can.

```mermaid
flowchart LR
    Visitor(["Visitor"])
    User(["User<br/>(student / staff)"])
    Admin(["Admin<br/>(Security Office)"])

    subgraph FindIt["FindIt system"]
        direction TB
        subgraph Public["Public"]
            UC1([Browse & search items])
            UC2([View item details & possible matches])
            UC3([Register])
            UC4([Log in / log out])
        end
        subgraph Members["Signed-in users"]
            UC5([Manage profile & password])
            UC6([Report lost item])
            UC7([Report found item<br/>+ hidden verification detail])
            UC8([Upload item photo])
            UC9([Edit / close own reports])
            UC10([View possible matches on dashboard])
            UC11([Submit claim on found item])
            UC12([Track my claims])
        end
        subgraph Office["Security Office"]
            UC13([View admin dashboard & statistics])
            UC14([Manage all items<br/>edit / status / delete])
            UC15([Log handed-in item for someone])
            UC16([Review claim vs verification detail])
            UC17([Approve / reject claim])
            UC18([Mark item collected])
            UC19([Manage users<br/>promote / demote / delete])
            UC20([Manage categories & locations])
            UC21([View activity log])
        end
    end

    Visitor --- UC1
    Visitor --- UC2
    Visitor --- UC3
    Visitor --- UC4

    User --- UC1
    User --- UC2
    User --- UC4
    User --- UC5
    User --- UC6
    User --- UC7
    User --- UC9
    User --- UC10
    User --- UC11
    User --- UC12

    UC6 -. "«extend»" .-> UC8
    UC7 -. "«extend»" .-> UC8
    UC17 -. "«include»" .-> UC16

    UC13 --- Admin
    UC14 --- Admin
    UC15 --- Admin
    UC16 --- Admin
    UC17 --- Admin
    UC18 --- Admin
    UC19 --- Admin
    UC20 --- Admin
    UC21 --- Admin
```

> The Admin is also a User (generalisation): an admin account can use every User use case as well.
> This is noted here rather than drawn, to keep the diagram readable.
