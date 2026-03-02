# 08_INTERACTION_STATE_SYSTEM — GILIME v1.0

---

# 1. Hover

button:hover
background: var(--c-primary-hover);

---

# 2. Active

button:active
background: var(--c-primary-press);

---

# 3. Focus

:focus-visible
outline: 3px solid var(--c-primary-ring);
outline-offset: 2px;

---

# 4. Disabled

opacity: 0.5;
pointer-events: none;

---

# 5. Bottom Sheet Motion

transition: transform 250ms ease-out;

---

# RULE
- hover/active 색상 직접 정의 금지
- ring은 primary-ring만 사용