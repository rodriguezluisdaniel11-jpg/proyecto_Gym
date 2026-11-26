const HERO_CHANGE_TIME = 7000;

const slides = [
    {
        image: "images/hero.webp",
        eyebrow: "TU MEJOR VERSIÓN EMPIEZA HOY",
        title: "Sé fuerte.",
        highlight: "Entrena sin límites.",
        description: "Equipos modernos, espacios profesionales y entrenadores que te acompañan para que alcances tus metas de forma segura y constante.",
        primaryText: "Ver planes",
        primaryHref: "#planes",
        secondaryText: "Conoce el gimnasio",
        secondaryHref: "#instalaciones",
        stats: [["+60", "Equipos"], ["7 días", "A la semana"], ["100%", "Compromiso"]]
    },
    {
        image: "images/functional.webp",
        eyebrow: "ENTRENA CON PROPÓSITO",
        title: "Muévete mejor.",
        highlight: "Rinde más.",
        description: "Combina fuerza, movilidad y acondicionamiento con espacios creados para un entrenamiento funcional completo.",
        primaryText: "Ver instalaciones",
        primaryHref: "#instalaciones",
        secondaryText: "Ver planes",
        secondaryHref: "#planes",
        stats: [["Fuerza", "Potencia"], ["Cardio", "Resistencia"], ["Funcional", "Movilidad"]]
    },
    {
        image: "images/boxing.webp",
        eyebrow: "SUBE LA INTENSIDAD",
        title: "Más energía.",
        highlight: "Más disciplina.",
        description: "Sesiones de acondicionamiento para mejorar cardio, coordinación y rendimiento sin caer en la rutina.",
        primaryText: "Conoce las áreas",
        primaryHref: "#instalaciones",
        secondaryText: "Inscríbete",
        secondaryHref: "#inscripcion",
        stats: [["01", "Enfoque"], ["02", "Disciplina"], ["03", "Progreso"]]
    }
];

const bgA = document.getElementById("heroBgA");
const bgB = document.getElementById("heroBgB");
const copy = document.getElementById("heroCopy");

const eyebrow = document.getElementById("heroEyebrow");
const title = document.getElementById("heroTitle");
const description = document.getElementById("heroDescription");
const primary = document.getElementById("heroPrimary");
const secondary = document.getElementById("heroSecondary");

const values = [
    document.getElementById("heroStat1Value"),
    document.getElementById("heroStat2Value"),
    document.getElementById("heroStat3Value")
];

const labels = [
    document.getElementById("heroStat1Label"),
    document.getElementById("heroStat2Label"),
    document.getElementById("heroStat3Label")
];

const dotsWrap = document.getElementById("heroDots");
const progress = document.getElementById("heroProgress");
const prev = document.getElementById("heroPrev");
const next = document.getElementById("heroNext");

let current = 0;
let timer;
let activeBg = 0;

slides.forEach(slide => {
    const img = new Image();
    img.src = slide.image;
});

function buildDots() {
    slides.forEach((_, i) => {
        const dot = document.createElement("button");
        dot.className = "hero-dot";
        dot.type = "button";
        dot.setAttribute("aria-label", `Ir a portada ${i + 1}`);
        dot.addEventListener("click", () => {
            goTo(i);
            restart();
        });
        dotsWrap.appendChild(dot);
    });
}

function updateDots() {
    [...dotsWrap.children].forEach((dot, i) => {
        dot.classList.toggle("active", i === current);
    });
}

function resetProgress() {
    progress.style.animation = "none";
    void progress.offsetWidth;
    progress.style.animation = `progressSlide ${HERO_CHANGE_TIME}ms linear forwards`;
}

function setBackground(image, immediate = false) {
    if (immediate) {
        bgA.style.backgroundImage = `url("${image}")`;
        bgA.classList.add("is-active");
        bgB.classList.remove("is-active");
        activeBg = 0;
        return;
    }

    const incoming = activeBg === 0 ? bgB : bgA;
    const outgoing = activeBg === 0 ? bgA : bgB;

    incoming.style.backgroundImage = `url("${image}")`;
    incoming.classList.add("is-active");
    outgoing.classList.remove("is-active");

    activeBg = activeBg === 0 ? 1 : 0;
}

function render(index, immediate = false) {
    const slide = slides[index];

    const apply = () => {
        current = index;
        setBackground(slide.image, immediate);

        eyebrow.textContent = slide.eyebrow;
        title.innerHTML = `${slide.title}<span>${slide.highlight}</span>`;
        description.textContent = slide.description;

        primary.textContent = slide.primaryText;
        primary.href = slide.primaryHref;

        secondary.textContent = slide.secondaryText;
        secondary.href = slide.secondaryHref;

        slide.stats.forEach((stat, i) => {
            values[i].textContent = stat[0];
            labels[i].textContent = stat[1];
        });

        updateDots();
        resetProgress();
        copy.classList.remove("is-changing");
    };

    if (immediate) {
        apply();
        return;
    }

    copy.classList.add("is-changing");
    setTimeout(apply, 220);
}

function goTo(index) {
    if (index < 0) index = slides.length - 1;
    if (index >= slides.length) index = 0;
    render(index);
}

function restart() {
    clearInterval(timer);
    timer = setInterval(() => goTo(current + 1), HERO_CHANGE_TIME);
    resetProgress();
}

prev.addEventListener("click", () => {
    goTo(current - 1);
    restart();
});

next.addEventListener("click", () => {
    goTo(current + 1);
    restart();
});

buildDots();
render(0, true);
timer = setInterval(() => goTo(current + 1), HERO_CHANGE_TIME);
