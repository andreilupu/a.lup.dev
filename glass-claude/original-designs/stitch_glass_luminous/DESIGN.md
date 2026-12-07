# Design System Document: The Luminous Lab

## 1. Overview & Creative North Star
The core philosophy of this design system is **"The Luminous Lab."** It is a high-end, editorial-inspired framework that rejects the rigid, boxed-in constraints of traditional SaaS dashboards. Instead, it treats the screen as a physical light table—an airy, translucent workspace where information is layered rather than boxed.

To move beyond the "template" look, this system utilizes **intentional asymmetry** and **atmospheric depth**. We break the grid by allowing elements to overlap slightly, using generous negative space to let the typography breathe, and employing vibrant "light leaks" that suggest a world existing beyond the edges of the frame. The goal is a digital experience that feels precision-engineered yet ethereal.

---

## 2. Colors & Surface Philosophy
The palette is a sophisticated study in high-key lighting. We utilize soft whites and cool-toned neutrals to create a sense of infinite space.

### The "No-Line" Rule
**Borders are a failure of hierarchy.** Within this system, 1px solid borders for sectioning are strictly prohibited. Boundaries must be defined through:
1.  **Tonal Shifts:** Placing a `surface-container-low` (#EEF1F3) card against a `surface` (#F5F7F9) background.
2.  **Negative Space:** Using the spacing scale to create distinct visual groupings.
3.  **Luminous Glows:** Using the `primary` (#006575) and `secondary` (#652FE7) tokens as blurred background accents to "anchor" content areas.

### Surface Hierarchy & Nesting
Treat the UI as stacked sheets of optical-grade glass. 
*   **Base:** `background` (#F5F7F9)
*   **Sub-Sections:** `surface-container-low` (#EEF1F3)
*   **Interactive Elements:** `surface-container-lowest` (#FFFFFF) for maximum "pop" and light reflection.
*   **Overlays:** `surface-bright` (#F5F7F9) with a 60% opacity and 20px Backdrop Blur.

### Signature Textures
Avoid flat fills for primary actions. Use subtle linear gradients (e.g., `primary` to `primary-container`) to give CTAs a "lit-from-within" quality. 

---

## 3. Typography: Precision & Modernity
The typographic system contrasts the technical precision of **Space Grotesk** with the humanistic clarity of **Manrope**.

*   **Display & Headlines (Space Grotesk):** These are your "Editorial Anchors." Use `display-lg` and `headline-lg` with tight letter spacing (-0.02em) to create an authoritative, high-precision feel. Don't be afraid of extreme scale—type should feel like a design element, not just content.
*   **Titles & Body (Manrope):** Used for information density. Manrope’s geometric yet friendly structure ensures readability. Use `body-lg` for primary insights and `body-md` for general interface text.
*   **Labels (Inter):** For micro-copy and technical data. The neutrality of Inter provides a "lab-certified" aesthetic to status tags and metadata.

---

## 4. Elevation & Depth: Tonal Layering
Traditional drop shadows are too heavy for "The Luminous Lab." We achieve lift through light physics.

*   **The Layering Principle:** Depth is achieved by "stacking." A `surface-container-lowest` (#FFFFFF) element floating over a `surface-dim` (#D0D5D8) background creates a natural, soft-edged separation.
*   **Ambient Shadows:** If a floating state is required (e.g., a dropdown or modal), use a shadow with a 40px-60px blur at 4% opacity. The color should be tinted with `surface-tint` (#006575) rather than pure black to maintain the airy aesthetic.
*   **The "Ghost Border" Fallback:** If accessibility requires a stroke, use `outline-variant` (#ABADAF) at 15% opacity. It should be felt, not seen.
*   **Glassmorphism:** All floating panels must use `surface-container-lowest` at 70% opacity with a `saturate(180%) blur(20px)` backdrop filter. This allows the vibrant background glows to bleed through the interface subtly.

---

## 5. Components

### Buttons
*   **Primary:** A gradient fill from `primary` (#006575) to `primary-dim` (#005866). High-precision `label-md` typography in `on-primary`. 
*   **Secondary:** `surface-container-highest` background with `primary` text. No border.
*   **Tertiary:** Transparent background with an underline that appears only on hover, using the `primary` token.

### Input Fields
*   **Default State:** `surface-container-low` fill. No border. Soft-edge `md` (0.75rem) corner radius.
*   **Focus State:** Background shifts to `surface-container-lowest` (#FFFFFF) with a 2px "glow" shadow using the `primary` color at 20% opacity.

### Chips (The "Lab Tags")
*   Small, technical capsules. Use `secondary-container` for the background and `on-secondary-container` for the text. Corner radius should always be `full` (9999px).

### Cards & Lists
*   **The Card Rule:** No dividers. Separate list items using 8px of vertical whitespace or a alternating subtle shift between `surface` and `surface-container-low`.
*   **The "Luminous" Card:** For featured content, place a blurred `secondary_fixed` (#D8CAFF) glow *behind* the card to make it appear as though it is emitting light.

---

## 6. Do’s and Don’ts

### Do:
*   **Use Asymmetry:** Place a large `display-lg` headline off-center to create editorial tension.
*   **Embrace "Air":** Use double the standard padding you would typically use. If it feels too empty, you’re doing it right.
*   **Layer Glows:** Place blurred circles of `inverse_primary` (#54E0FD) behind translucent containers to simulate a lab-like light table.

### Don't:
*   **Don't use pure black:** Use `on-surface` (#2C2F31) for text to keep the contrast sophisticated, not jarring.
*   **Don't use hard edges:** Every container should use at least the `DEFAULT` (0.5rem) roundedness to maintain the "soft glass" feel.
*   **Don't use 100% opaque borders:** This shatters the illusion of the "Luminous Lab." If it needs a line, use a background color change.
*   **Don't crowd the edges:** Elements should never touch the edge of the viewport. Maintain a "Safe Zone" of at least `xl` spacing.