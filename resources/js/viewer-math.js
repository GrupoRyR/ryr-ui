// Pure geometry of <x-ryr::viewer>. A view is { r, mode, s, x, y }: rotation in degrees (multiples of 90), the mode
// it follows on resize (fit = whole file, width = fit width, free = the person zoomed or panned), the scale and the
// offset of the photo centre from the stage centre, in CSS pixels. box and size are { w, h }.
export const MIN_SCALE = 0.05;
export const MAX_SCALE = 8;

export const clampScale = s => Math.min(MAX_SCALE, Math.max(MIN_SCALE, s));

// The size the photo takes on screen once turned: a quarter turn swaps width and height.
export const turned = (size, r) => (((r % 180) + 180) % 180 ? { w: size.h, h: size.w } : { w: size.w, h: size.h });

// Scale and offset for the whole file (fit) or the full width (width, starting at the top of the photo).
export function fit(mode, box, size, r) {
  const d = turned(size, r);
  const s = mode === 'width' ? box.w / d.w : Math.min(box.w / d.w, box.h / d.h);
  return { s, x: 0, y: mode === 'width' ? Math.max(0, (d.h * s - box.h) / 2) : 0 };
}

// A photo bigger than the stage pans only until its edge meets the stage edge; a smaller one stays centred.
export function clampOffset(view, box, size) {
  const d = turned(size, view.r);
  const mx = Math.max(0, (d.w * view.s - box.w) / 2), my = Math.max(0, (d.h * view.s - box.h) / 2);
  return { x: Math.min(mx, Math.max(-mx, view.x)), y: Math.min(my, Math.max(-my, view.y)) };
}

// Zoom by k keeping the point (px, py) (relative to the stage centre) where it is on screen.
export function zoomAt(view, k, px, py, box, size) {
  const s = clampScale(view.s * k), f = s / view.s;
  const next = { ...view, s, x: px - f * (px - view.x), y: py - f * (py - view.y), mode: 'free' };
  return { ...next, ...clampOffset(next, box, size) };
}

// Double click: zoomed in past the whole-file scale goes back to it, otherwise it zooms in.
export const isZoomedIn = (view, box, size) => view.s > fit('fit', box, size, view.r).s * 1.05;

export const transformOf = view =>
  `translate(-50%, -50%) translate(${view.x}px, ${view.y}px) rotate(${view.r}deg) scale(${view.s})`;
