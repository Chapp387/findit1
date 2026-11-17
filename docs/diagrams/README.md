# FindIt Diagrams

All diagrams are written in [Mermaid](https://mermaid.js.org/) and render directly on GitHub.
Ready-made PNG exports (2× scale, white background) for the Word report are in [`png/`](png/):

| PNG | Source |
|---|---|
| [erd.png](png/erd.png) | erd.md |
| [use-case.png](png/use-case.png) | use-case.md |
| [dfd-level-0.png](png/dfd-level-0.png), [dfd-level-1.png](png/dfd-level-1.png) | dfd.md |
| [flowchart-1-report-item.png](png/flowchart-1-report-item.png), [flowchart-2-auto-matching.png](png/flowchart-2-auto-matching.png), [flowchart-3-claim-submission.png](png/flowchart-3-claim-submission.png), [flowchart-4-claim-review.png](png/flowchart-4-claim-review.png) | flowcharts.md |
| [architecture-logical.png](png/architecture-logical.png), [architecture-deployment.png](png/architecture-deployment.png) | architecture.md |

They were rendered with [@mermaid-js/mermaid-cli](https://github.com/mermaid-js/mermaid-cli) (not part of the project).
To regenerate one after editing, copy the diagram's code block into a `.mmd` file and run:

```bash
docker run --rm -u $(id -u):$(id -g) -v "$PWD":/data minlag/mermaid-cli -i /data/erd.mmd -o /data/erd.png -s 2 -b white
```

| Diagram | File | Report section |
|---|---|---|
| Entity Relationship Diagram | [erd.md](erd.md) | Figure 3.5 – Database design |
| Use case diagram (Visitor, User, Admin) | [use-case.md](use-case.md) | Figure 3.2 |
| Data Flow Diagram – Level 0 (context) and Level 1 | [dfd.md](dfd.md) | Figures 3.3 and 3.4 |
| Flowcharts: reporting, auto-matching, claim submission, claim review/collection | [flowcharts.md](flowcharts.md) | Figures 3.6 – 3.9 |
| System architecture (logical + deployment) | [architecture.md](architecture.md) | Figure 3.1 |
