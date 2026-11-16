// Small geodesy helpers so long-haul routes are drawn as great-circle arcs (curved like on a globe)
// instead of straight lines on the flat Web-Mercator map.

const RAD = Math.PI / 180;
const DEG = 180 / Math.PI;

/** Make longitudes continuous (each within 180 degrees of the previous one) so routes can cross the date line. */
export function unwrap(points) {
    const out = [];
    points.forEach((p, i) => {
        let lng = p[1];
        if (i > 0) {
            const prev = out[i - 1][1];
            while (lng - prev > 180) lng -= 360;
            while (lng - prev < -180) lng += 360;
        }
        out.push([p[0], lng]);
    });
    return out;
}

/** Great-circle path between two [lat, lng] points. The first point keeps its longitude. */
export function greatCircle(a, b, steps = 48) {
    const [p1, l1, p2, l2] = [a[0] * RAD, a[1] * RAD, b[0] * RAD, b[1] * RAD];
    const d = 2 * Math.asin(Math.sqrt(
        Math.sin((p2 - p1) / 2) ** 2 + Math.cos(p1) * Math.cos(p2) * Math.sin((l2 - l1) / 2) ** 2
    ));
    if (!isFinite(d) || d < 1e-6) return [a, b];

    const pts = [];
    for (let i = 0; i <= steps; i++) {
        const f = i / steps;
        const A = Math.sin((1 - f) * d) / Math.sin(d);
        const B = Math.sin(f * d) / Math.sin(d);
        const x = A * Math.cos(p1) * Math.cos(l1) + B * Math.cos(p2) * Math.cos(l2);
        const y = A * Math.cos(p1) * Math.sin(l1) + B * Math.cos(p2) * Math.sin(l2);
        const z = A * Math.sin(p1) + B * Math.sin(p2);
        pts.push([Math.atan2(z, Math.sqrt(x * x + y * y)) * DEG, Math.atan2(y, x) * DEG]);
    }

    // keep the arc continuous and aligned with the (possibly unwrapped) start longitude
    for (let i = 1; i < pts.length; i++) {
        while (pts[i][1] - pts[i - 1][1] > 180) pts[i][1] -= 360;
        while (pts[i][1] - pts[i - 1][1] < -180) pts[i][1] += 360;
    }
    const shift = Math.round((a[1] - pts[0][1]) / 360) * 360;
    return pts.map((p) => [p[0], p[1] + shift]);
}

/** Connect consecutive (already unwrapped) points with great-circle arcs. */
export function routeArc(points, steps = 48) {
    let out = [];
    for (let i = 0; i < points.length - 1; i++) {
        const seg = greatCircle(points[i], points[i + 1], steps);
        out = out.concat(out.length ? seg.slice(1) : seg);
    }
    return out.length ? out : points;
}
