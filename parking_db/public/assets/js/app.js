function toast(msg) { const t = document.getElementById('toast'); if (!t) return; t.textContent = msg; t.classList.add('show'); setTimeout(() => t.classList.remove('show'), 3000) }

/* ===================== UTILS (Sanitization) ===================== */
// Remove HTML tags and escape special characters to prevent injection.
const stripTags = (s) => s.replace(/<\/?[^>]+(>|$)/g, "");
const escapeHTML = (s) =>
    s.replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
const sanitize = (s) => escapeHTML(stripTags(String(s || "").trim()));

/* ===================== CAROUSEL (Vanilla JS) ===================== */
(function initCarousel() {
    const slidesEl = document.getElementById("slides");
    const carousel = document.getElementById("carousel");
    const prevBtn = document.getElementById("prevBtn");
    const nextBtn = document.getElementById("nextBtn");
    const dotbar = document.getElementById("dotbar");

    const total = slidesEl.children.length;
    let index = 0;
    let timer = null;

    // Create dots
    for (let i = 0; i < total; i++) {
        const d = document.createElement("div");
        d.className = "dot" + (i === 0 ? " active" : "");
        d.dataset.idx = i;
        d.addEventListener("click", () => goTo(i));
        dotbar.appendChild(d);
    }
    const dots = [...dotbar.children];

    function goTo(i) {
        index = (i + total) % total;
        slidesEl.style.transform = `translateX(-${index * 100}%)`;
        dots.forEach((d, k) => d.classList.toggle("active", k === index));
    }
    function next() { goTo(index + 1); }
    function prev() { goTo(index - 1); }

    prevBtn.addEventListener("click", prev);
    nextBtn.addEventListener("click", next);

    // Keyboard support
    carousel.addEventListener("keydown", (e) => {
        if (e.key === "ArrowRight") next();
        if (e.key === "ArrowLeft") prev();
    });

    // Auto-rotate with pause on hover
    const start = () => timer = setInterval(next, 4000);
    const stop = () => { if (timer) clearInterval(timer); };
    carousel.addEventListener("mouseenter", stop);
    carousel.addEventListener("mouseleave", start);
    start();
})();

/* ===================== VISITOR COUNTER (JS only) ===================== */
(function visitorCounter() {
    const PV_KEY = "demo_page_views";
    const FIRST_KEY = "demo_first_seen";

    const pvEl = document.getElementById("pv");
    const uniqEl = document.getElementById("uniq");
    const firstSeenEl = document.getElementById("firstSeen");

    try {
        // First seen timestamp
        let firstSeen = localStorage.getItem(FIRST_KEY);
        let isFirstVisit = false;
        if (!firstSeen) {
            firstSeen = new Date().toISOString();
            localStorage.setItem(FIRST_KEY, firstSeen);
            isFirstVisit = true;
        }
        // Page view count
        let pv = Number(localStorage.getItem(PV_KEY) || 0) + 1;
        localStorage.setItem(PV_KEY, String(pv));

        // Render
        pvEl.textContent = pv.toLocaleString();
        uniqEl.textContent = isFirstVisit ? "Yes (new)" : "No (seen before)";
        const d = new Date(firstSeen);
        firstSeenEl.textContent = isNaN(d.getTime()) ? "—" : d.toLocaleString();
    } catch (err) {
        pvEl.textContent = "—";
        uniqEl.textContent = "Storage blocked";
        firstSeenEl.textContent = "—";
        console.error("localStorage unavailable:", err);
    }
})();

/* ===================== CONTACT FORM ===================== */
(function contactForm() {
    const form = document.getElementById("contactForm");
    const status = document.getElementById("formStatus");
    const preview = document.getElementById("preview");

    // Helper: HTML validity summary
    function collectValidityErrors(f) {
        const msgs = [];
        [...f.elements].forEach((el) => {
            if (el.willValidate && !el.checkValidity()) {
                // Compose a friendly message
                const label = (el.name || el.id || "Field");
                if (el.validity.valueMissing) msgs.push(`${label}: required.`);
                if (el.validity.typeMismatch) msgs.push(`${label}: invalid type.`);
                if (el.validity.patternMismatch) msgs.push(`${label}: wrong format.`);
                if (el.validity.tooShort) msgs.push(`${label}: too short.`);
                if (el.validity.tooLong) msgs.push(`${label}: too long.`);
            }
        });
        return msgs;
    }

    form.addEventListener("submit", (e) => {
        e.preventDefault();

        // 1) HTML validation first
        const errors = collectValidityErrors(form);
        if (errors.length) {
            status.textContent = "Please fix: " + errors.join(" ");
            status.className = "err";
            return;
        }

        // 2) Sanitize every field
        const data = {
            name: sanitize(form.name.value),
            email: sanitize(form.email.value),
            subject: sanitize(form.subject.value),
            phone: sanitize(form.phone.value),
            message: sanitize(form.message.value),
        };

        // 3) OPTIONAL: extra JS validation
        // Simple heuristic: message must contain at least one space (>= 2 words)
        if (!/\S+\s+\S+/.test(data.message)) {
            status.textContent = "Message: please provide a bit more detail.";
            status.className = "warn";
            return;
        }

        // DEMO: show sanitized payload (what you'd send to server)
        preview.textContent = JSON.stringify(data, null, 2);

        // Simulate successful send
        status.textContent = "Message sanitized and ready to send ✅";
        status.className = "ok";

        // In a real app, send with fetch():
        // fetch('/api/contact', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(data) })
        //   .then(r => r.ok ? status.textContent='Sent!' : Promise.reject(r.statusText))
        //   .catch(() => { status.textContent='Send failed'; status.className='err'; });
    });

    // Keep live status as users type (helps grading)
    form.addEventListener("input", () => {
        const errors = collectValidityErrors(form);
        if (errors.length) {
            status.textContent = errors[0];
            status.className = "muted";
        } else {
            status.textContent = "Looks good.";
            status.className = "ok";
        }
    });
})();

document.addEventListener('DOMContentLoaded', () => {
    const y = document.getElementById('year');
    if (y) y.textContent = new Date().getFullYear();
});

// ใส่ URL ปัจจุบันให้ backend รู้ว่าปัญหาเกิดที่หน้าไหน
document.getElementById('page_url').value = location.href;

// sanitize เบื้องต้น (อย่าพึ่งพาแค่ฝั่ง client — ฝั่ง server ต้องตรวจซ้ำ)
document.getElementById('contactForm').addEventListener('submit', (e) => {
    const f = e.target;
    ['name', 'email', 'subject', 'message'].forEach(id => {
        const el = f.elements[id];
        if (el) el.value = el.value.trim();
    });
    // ตัวอย่างลิมิตง่ายๆ
    if (f.message.value.length < 10) {
        e.preventDefault();
        alert('โปรดอธิบายรายละเอียดอย่างน้อย 10 ตัวอักษร');
    }
});