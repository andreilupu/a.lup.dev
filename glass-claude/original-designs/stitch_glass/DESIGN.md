# Design System Specification: Luminous Depth

## 1. Overview & Creative North Star
The "Creative North Star" for this design system is **The Ethereal Lab**. It is a visual language that rejects the static, flat nature of traditional web interfaces in favor of a living, breathing environment. By combining the precision of modern typography with the fluidity of organic light, this system creates an experience that feels both high-tech and human.

We break the "template" look through **Atmospheric Layering**. Instead of partitioning content with rigid grids and harsh lines, we use depth and light to guide the eye. Asymmetry is intentional—floating panels, overlapping containers, and varying blur densities create a sense of physical space where data doesn't just sit on a screen; it inhabits an environment.

## 2. Colors
Our palette is rooted in the deep void of a digital night, punctuated by high-energy accents.

### The Palette
- **Core Surfaces**: `surface` (#0b0e14) and `surface_container` (#161a21).
- **Primary Accent**: `primary` (#81ecff) — A vibrant cyan for primary actions and focus states.
- **Secondary Accent**: `secondary` (#e966ff) — An electric purple for highlights and creative energy.
- **System Feedback**: `error` (#ff6e84) used sparingly against dark backdrops.

### The "No-Line" Rule
Traditional 1px solid borders are strictly prohibited for sectioning or layout structure. Boundaries must be defined through:
1. **Tonal Transitions:** Transitioning from `surface_container_low` to `surface_container_high`.
2. **Backdrop Blurs:** Using `backdrop-filter: blur(16px)` to physically separate a floating element from the organic glow behind it.

### The "Glass & Gradient" Rule
To achieve a signature feel, interactive elements should leverage subtle gradients. Use a transition from `primary` to `primary_container` for CTAs. Backgrounds are never flat; they must feature "glow blobs" using `secondary` and `tertiary` tokens with a 40-60% opacity, placed asymmetrically to create a sense of movement.

## 3. Typography
The typography is the anchor of this system, providing high-contrast clarity against the soft, translucent surfaces.

- **Display & Headlines:** Use **Plus Jakarta Sans**. These should be bold and expansive. Use `display-lg` (3.5rem) for hero statements to create an editorial, high-fashion feel.
- **Body & Titles:** Use **Inter**. It provides the mathematical precision needed for readability on glass surfaces.
- **Hierarchy as Identity:** The contrast between a massive `headline-lg` and a tiny, tracked-out `label-sm` creates a sophisticated, "designed" look that distinguishes this system from generic SaaS platforms.

## 4. Elevation & Depth
In this system, depth is a functional tool, not just an effect.

### The Layering Principle
Stacking `surface-container` tiers creates a natural hierarchy. 
- **Base:** `surface`
- **Sectioning:** `surface_container_low`
- **Interactive Cards:** `surface_container_highest` 
By nesting a "highest" tier inside a "low" tier, you create an effortless lift without visual clutter.

### Ambient Shadows
When an object must "float" (e.g., a modal or floating action button), use multi-layered shadows.
- **Shadow Token:** Large blur (32px-64px), low opacity (6%). The color should not be black, but a tinted version of `on_surface` (#ecedf6) to simulate light passing through glass.

### The "Ghost Border" Fallback
If a border is required for accessibility, use the "Ghost Border": the `outline_variant` token at 15% opacity. This defines the edge without "trapping" the content in a hard box.

### Glassmorphism Constants
- **Blur Density:** `blur(16px)`
- **Surface Alpha:** Surface colors should be applied at 60-80% opacity to allow background "glows" to bleed through.

## 5. Components

### Buttons
- **Primary:** A gradient from `primary` to `primary_container`. White text (`on_primary`). No border. `rounded-full`.
- **Secondary:** Glass-based. `surface_container_high` at 40% opacity with a `blur(12px)`. 1px "Ghost Border" using `outline_variant`.
- **Tertiary:** Pure text using `primary` or `secondary` color tokens, with a high-contrast hover state.

### Input Fields
- **Container:** `surface_container_lowest` with a 1px `outline_variant` at 10% opacity.
- **Focus State:** Border shifts to 1px solid `primary`. A soft, cyan outer glow (4px blur) is permitted to simulate "active energy."

### Cards
Cards must never use dividers. Use vertical whitespace (from your spacing scale) or subtle shifts from `surface_container_low` to `surface_container` to separate content blocks.

### The Glass HUD (Signature Component)
For navigation or toolbars, use a floating, highly rounded (`rounded-xl` or `full`) container with `backdrop-filter: blur(24px)`. This should "stitch" together disparate actions into a single, elegant floating unit.

## 6. Do's and Don'ts

### Do
- **Do** allow background glow blobs to overlap with glass panels; the resulting color shifts are the "soul" of the system.
- **Do** use `rounded-xl` (1.5rem) for large containers to maintain a sophisticated, modern silhouette.
- **Do** lean into white space. Editorial layouts require room to breathe.

### Don't
- **Don't** use pure black (#000000) for shadows. It kills the translucency of the glass.
- **Don't** use 100% opaque borders. It breaks the "Ethereal Lab" illusion.
- **Don't** align everything to a rigid, center-only grid. Offset elements slightly to create visual interest and a bespoke feel.
- **Don't** use dividers. If you feel you need a line to separate content, you haven't used enough white space or tonal shifting.