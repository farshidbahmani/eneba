# Request validation split (Interface vs Domain)

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture

**Decision — Option C**

**Interface layer:**

- Symfony **Serializer** + **Validator** on dedicated **request DTOs** (readonly where practical).
- Validates shape, required fields, types, formats, lengths, basic constraints.
- Map to Application **commands/queries**.
- Failures → **422** RFC 9457 Problem Details with **`errors`** extension — map to **`ValidationError`** (ADR-0163); no Symfony paths on wire.

**Domain / Application:**

- **Business invariants** independent of HTTP validation.
- Examples: stock, offer purchasability, reservation eligibility, `reviewId` validity, order constraints.
- **Never** rely on DTO validation alone.

**Confirmations:**

- **Money:** integer **cents** in DTOs and API responses; **no floats**.
- **No** buyer/user id in body/query for buyer-scoped ops; identity from **server session** only.
- Domain **free** of Serializer/Validator.

**OPEN:**

- MapRequestPayload vs manual mapping
- Which rules live in Domain entities vs Application services

**Principle:**

- Interface = request shape; Domain/Application = business correctness.