# 05_DESIGN_TOKENS_SPEC — GILIME v1.0 (LOCK)

기준:
- 구조: 네이버 지도 UI 패턴
- 타이포: Android Pretendard 기준
- 브랜딩: Gilime Lime
- 시스템: CSS Custom Properties 기반

---

# 1. COLOR SYSTEM

## 1.1 Brand

--c-primary: #7ED957;
--c-primary-press: #6AC447;
--c-primary-hover: #8FE06C;
--c-primary-ring: rgba(126,217,87,0.28);

--c-on-primary: #0B1A00;

---

## 1.2 Neutral

--c-bg: #F7F8F9;
--c-surface: #FFFFFF;
--c-surface-variant: #F2F4F5;

--c-text: #111111;
--c-text-muted: #666666;
--c-text-subtle: #8C8C8C;

--c-outline: #E5E7EB;
--c-line: #E5E7EB;

---

## 1.3 Status

--c-success: #16A34A;
--c-warning: #F59E0B;
--c-error: #DC2626;
--c-info: #2563EB;

---

## 1.4 Map Accent

--c-route-main: #2563EB;
--c-route-alt: #4D7C0F;
--c-route-shuttle: #7C3AED;

---

# 2. SPACING SYSTEM (4px grid)

--sp-1: 4px;
--sp-2: 8px;
--sp-3: 12px;
--sp-4: 16px;
--sp-5: 20px;
--sp-6: 24px;
--sp-7: 28px;
--sp-8: 32px;
--sp-9: 40px;
--sp-10: 48px;

---

# 3. RADIUS SYSTEM

--r-sm: 6px;
--r-md: 10px;
--r-lg: 16px;
--r-xl: 20px;
--r-pill: 999px;

---

# 4. HEIGHT TOKENS

--h-input: 48px;
--h-chip: 32px;
--h-cta: 52px;
--h-bottom-nav: 54px;

---

# 5. SHADOW SYSTEM (Material-lite)

--shadow-1: 0 1px 3px rgba(0,0,0,0.06);
--shadow-2: 0 4px 12px rgba(0,0,0,0.08);
--shadow-sheet: 0 -4px 20px rgba(0,0,0,0.08);

---

# 6. Z-INDEX SCALE

--z-map: 1;
--z-overlay: 100;
--z-sheet: 200;
--z-modal: 300;
--z-toast: 400;

---

# LOCK RULE
- HEX 직접 사용 금지
- 모든 색상은 위 토큰만 사용