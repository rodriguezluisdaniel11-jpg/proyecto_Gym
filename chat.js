const openChat = document.getElementById("openCoachChat");
const closeChat = document.getElementById("closeCoachChat");
const coachChat = document.getElementById("coachChat");
const sendButton = document.getElementById("sendMessage");
const input = document.getElementById("chatInput");
const messages = document.getElementById("chatMessages");

// Reemplaza por el WhatsApp real del gimnasio, sin + ni espacios.
const HUMAN_COACH_WHATSAPP = "18090000000";

openChat?.addEventListener("click", () => {
    coachChat.classList.add("active");
});

closeChat?.addEventListener("click", () => {
    coachChat.classList.remove("active");
});

function addUserMessage(text) {
    const div = document.createElement("div");
    div.className = "message user";
    div.innerHTML = `<p>${escapeHTML(text)}</p>`;
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
}

function addBotMessage(text) {
    const div = document.createElement("div");
    div.className = "message bot";
    div.innerHTML = `<p>${escapeHTML(text).replace(/\n/g, "<br>")}</p>`;
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
}

function escapeHTML(text) {
    return String(text)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;");
}

function addTypingIndicator() {
    const div = document.createElement("div");
    div.className = "message bot";
    div.id = "typingIndicator";
    div.innerHTML = "<p>GYM+ Coach está escribiendo...</p>";
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
}

function removeTypingIndicator() {
    document.getElementById("typingIndicator")?.remove();
}

async function getBotResponse(text) {
    addTypingIndicator();

    try {
        const response = await fetch("./api/chat.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({ message: text })
        });

        const data = await response.json();
        removeTypingIndicator();

        if (!response.ok) {
            addBotMessage(data.reply || "No pude responder en este momento.");
            return;
        }

        addBotMessage(data.reply);
    } catch (error) {
        console.error(error);
        removeTypingIndicator();
        addBotMessage("No pude conectar con GYM+ Coach. Verifica que Apache esté iniciado en XAMPP.");
    }
}

function sendMessage() {
    const text = input.value.trim();
    if (!text) return;

    addUserMessage(text);
    input.value = "";
    getBotResponse(text);
}

sendButton?.addEventListener("click", sendMessage);

input?.addEventListener("keydown", event => {
    if (event.key === "Enter") {
        event.preventDefault();
        sendMessage();
    }
});

function quickMessage(text) {
    addUserMessage(text);
    getBotResponse(text);
}

function openHumanCoach() {
    addBotMessage("Claro. Te comunicaré con uno de nuestros coaches humanos.");

    const message =
        "Hola, vengo desde la página de GYM+. Estuve conversando con el asistente virtual y quiero hablar con un coach.";

    const url =
        `https://wa.me/${HUMAN_COACH_WHATSAPP}?text=${encodeURIComponent(message)}`;

    setTimeout(() => window.open(url, "_blank"), 600);
}

window.quickMessage = quickMessage;
window.openHumanCoach = openHumanCoach;
