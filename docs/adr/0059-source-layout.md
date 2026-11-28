# Source code layout

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture

**Repository:** Symfony app root is **`backend/`** — [ADR-0077](./0077-repository-layout-infra-backend-frontend.md).

**Decision — Option A, `Shared` minimal IN:**

- **`backend/src/{Context}/{Layer}/...`** with PSR-4 root **`App\`**.
- Example: `backend/src/Order/Application/CreateOrder/` → `App\Order\Application\CreateOrder\`.

**`backend/src/Shared/Infrastructure/`** only for cross-cutting **technical** infrastructure **without business rules**, e.g.:

- Encryption service (ADR-0036)
- Clock abstraction

**Constraints:**

- **No** business entities, domain services, use cases, or rules in **Shared**.
- **No** shared domain model or dumping ground.
- Contexts **must not** depend on another context's **internal** Domain or Infrastructure.
- Cross-context via **Application ports** only.
- **No** separate Symfony bundles per context (MVP).

**OPEN:**

- Deptrac layer rules file location
- Whether `Shared\Domain` is forbidden entirely (yes by constraint)