# RAMZA | Editorial preview

Open /preview/editorial in the local Laravel environment. Run npm ci and npm run build inside resources/studio to reproduce the preview bundle. The public homepage does not import these assets.

## Three directions

1. The aperture (built). Ninety-six metallic fins rotate together. The silhouette connects the portal motif to camera optics and changing perspectives.
2. The contact sheet. A floating stack of stills separates into a film strip, then settles into the four-column gallery. This would put member work first and would require permission for featured assets.
3. The folded brief. A single paper surface unfolds from an envelope into a storyboard, then a delivery folder. This would emphasize the milestones and payment flow.

## Art direction

Warm paper #f5f3ee, charcoal #22231e, champagne metal #c2ac91. Bold uppercase Arial headings, Georgia italic captions. The visual contrast progresses from a dusk image of Amman to warm paper and back to an architectural interior. Buttons and the ticker respond to pointer hover. Reduced motion disables scroll interpolation, parallax, continuous rotation and ticker movement.

## Choreography and code

1. At rest the sculpture turns around a slowly moving axis over Amman.
2. The first 44% of the story spreads and twists the fins as the service strip enters.
3. Between 24% and 68% it moves right beside the manifesto and brightens. Narrow viewports soften it to keep text readable.
4. From 74% to 100% it fades before the gallery. The statement uses image parallax. The last section offers a project brief or a separate contact draft.

React owns the controls. Tailwind handles layout. Lenis uses GSAP's ticker. ScrollTrigger maps the story to a number between 0 and 1. Three.js loads separately and uses InstancedMesh to share one geometry and material. The render loop pauses offscreen. A minimal adaptation inside a GSAP context follows.

```js
const sync = ({ progress }) => sculpture.set(progress)
ScrollTrigger.create({
  trigger: '.story',
  start: 'top top',
  end: 'bottom bottom',
  onRefresh: sync,
  onUpdate: sync
})
```

See resources/studio/index.jsx for integration and sculpture.js for the per-frame interpolation. No WebGL is needed for the still background, search or navigation. The contact draft downloads locally until RAMZA_CONTACT_EMAIL is configured. With an address it opens a mail client for review. No automatic sending.

## QA

Chrome, Intel Iris Xe, 1366 × 800. A two-second scripted scroll averaged 60.15 requestAnimationFrame callbacks per second. This measures callback cadence, not guaranteed GPU presentation. Checked horizontal bounds at 320, 390, 768 and 1024 CSS pixels. Tested the mobile nav, reduced motion, contact download and handoff to the directory. Check physical phones and slower connections before promotion.
