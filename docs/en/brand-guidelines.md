# Brand guidelines of the site styles

*Version française : [../fr/brand-guidelines.md](../fr/brand-guidelines.md)*

The site offers several **styles** in *Oasis Couleurs > Site appearance* (*Apparence du
site*; see the [administration guide](administration-guide.md), §12). This document
describes the three complete brand guidelines: the main one, **Oasis Couleurs (CMYK)**,
taken from the logo, and two alternative ones, **Prestige** and **Nature**. They are
activated in one click, with a private preview before activation.

Rules shared by all brand guidelines:

- Links and buttons have a contrast of at least **4.5:1** with their text (level AA of
  the WCAG accessibility guidelines), which the automated tests check (`php tests/unit.php`).
- All fonts are free (SIL OFL licence) and hosted on the site (no call to Google Fonts).
  Arabic always has its own font, and the layout switches to right-to-left.
- The **logo image** (*Customize > Site Identity*) does not change from one style to
  another. The provisional logo (drawn palm tree) takes the colours of the style. For
  lasting use of Prestige or Nature, plan a version of the logo in these colours (to be
  produced by Oasis Couleurs; not provided here).

## 1. Oasis Couleurs (CMYK), main brand guideline

Spirit: a colourful, creative and approachable printing company. The four CMYK inks of the logo.

| Role | Colour | Code |
| --- | --- | --- |
| Decoration 1 (cyan) | Logo cyan | `#08A2ED` |
| Decoration 2 (magenta) | Logo magenta | `#F50683` |
| Decoration 3 (yellow) | Logo yellow | `#FAD20F` |
| Text, footer | Black | `#111111` |
| Buttons | Dark magenta (white text) | `#C8056B` |
| Links | Dark cyan | `#0477B3` |

- Fonts: **Inter** (text and headings), **Noto Sans Arabic** (Arabic). Bold headings (750).
- Shapes: pill buttons, 14 px rounding, CMYK stripe under the header and above the footer.
- Pure magenta and cyan are only used for decoration: they are too light for text on a
  white background.

## 2. Prestige (navy and gold)

Spirit: high-end printing (luxury stationery, invitations, premium packaging, gilding).
Sober, elegant, classic typography.

| Role | Colour | Code | Contrast |
| --- | --- | --- | --- |
| Decoration 1 | Steel blue | `#3D5A80` | – |
| Decoration 2 | Burgundy | `#7A1F3D` | – |
| Decoration 3 (footer headings) | Gold | `#C9A227` | 6.6:1 on navy |
| Text, footer | Deep navy | `#14213D` | 16:1 on white |
| Buttons | Navy (white text) | `#14213D` | 16:1 |
| Links | Burgundy | `#7A1F3D` | 10:1 on white |
| Announcement bar | Navy (white text) | `#14213D` | 16:1 |

- Fonts: headings in **Playfair Display** (serif, weight 600), text in **Inter**,
  Arabic in **Noto Kufi Arabic** (Kufic style, more formal).
- Shapes: square buttons, 2 px rounding, no CMYK stripe.
- Usage: keep gold for small elements (headings, rules, icons), never for body text on a
  white background (contrast only 2.4:1).

## 3. Nature (green and kraft)

Spirit: responsible printing (recycled paper, kraft, plant-based inks), warm and
friendly. Soft shapes, rounded typography.

| Role | Colour | Code | Contrast |
| --- | --- | --- | --- |
| Decoration 1 | Leaf green | `#52B788` | – |
| Decoration 2 | Terracotta | `#BC4B2B` | – |
| Decoration 3 (footer headings) | Kraft | `#E9C46A` | > 9:1 on dark green |
| Text, footer | Very dark green | `#1B2A24` | 15:1 on white |
| Buttons | Forest green (white text) | `#2D6A4F` | 6.4:1 |
| Links | Fir green | `#1D5C46` | 7.9:1 on white |
| Announcement bar | Kraft (dark text) | `#E9C46A` | > 11:1 |

- Fonts: text in **Nunito** (rounded, 18 px), headings in **Montserrat** (weight 700),
  Arabic in **Cairo**.
- Shapes: pill buttons, 20 px rounding, no CMYK stripe.
- Usage: leaf green and kraft are for decoration and backgrounds, not for text on white.
- Do not use this style to claim environmental commitments (labels, certified papers…)
  that Oasis Couleurs has not confirmed: it is a visual mood, not a promise.

## Previews

Generated with a simplified parent theme (without GeneratePress): the overall look is
right, not every detail. [Prestige](../assets/apercu-style-prestige.png) · [Nature, bottom of the page](../assets/apercu-style-nature.png)

## Changing or creating a brand guideline

Duplicate the closest style, then change the copy (*Edit*): colours, fonts, shapes,
header, footer. A warning appears if a colour makes links or buttons hard to read.
Export the style (`.json` file) to keep it or to move it to the live site.
