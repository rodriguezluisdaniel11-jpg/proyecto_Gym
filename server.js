import express from "express";
import OpenAI from "openai";
import dotenv from "dotenv";
import fs from "fs/promises";

dotenv.config();

const app = express();
const PORT = process.env.PORT || 3000;

app.use(express.json());
app.use(express.static("."));

// La web y sus formularios funcionan aunque todavía no configures la API de OpenAI.
const openai = process.env.OPENAI_API_KEY
    ? new OpenAI({ apiKey: process.env.OPENAI_API_KEY })
    : null;

app.get("/api/health", (req, res) => {
    res.json({
        ok: true,
        message: "Servidor GYM+ funcionando"
    });
});

app.post("/api/chat", async (req, res) => {
    try {
        if (!openai) {
            return res.status(503).json({ reply: "El asistente virtual no está configurado todavía. Puedes utilizar los formularios del sitio." });
        }
        const { message } = req.body;

        if (!message || typeof message !== "string") {
            return res.status(400).json({
                reply: "No recibí ningún mensaje."
            });
        }

        const response = await openai.responses.create({
            model: "gpt-6-luna",
            instructions: `
Eres GYM+ Coach, el asistente virtual inicial del gimnasio GYM+.

Habla siempre en español, de manera breve, natural, amable y profesional.

Puedes orientar sobre:
- planes y membresías
- horarios
- clases
- instalaciones
- entrenadores
- proceso de inscripción
- objetivos generales de entrenamiento

No inventes precios, horarios, direcciones ni promociones.
Si no tienes un dato, dilo y ofrece comunicar al cliente con un coach humano.
Nunca afirmes que eres una persona humana.
No hagas diagnósticos médicos.
            `,
            input: message
        });

        res.json({
            reply: response.output_text
        });

    } catch (error) {
        console.error("ERROR OPENAI");
        console.error("STATUS:", error.status);
        console.error("CODE:", error.code);
        console.error("TYPE:", error.type);
        console.error("MESSAGE:", error.message);

        res.status(error.status || 500).json({
            reply: "Ahora mismo tengo problemas para responder. Inténtalo nuevamente en unos momentos."
        });
    }
});

/* =====================================================
   INSCRIPCIONES
   Recibe el formulario HTML del modal de inscripción,
   valida los datos en el servidor y los guarda en
   inscripciones.json (reemplaza al antiguo Google Form).
===================================================== */
const ARCHIVO_INSCRIPCIONES = "./inscripciones.json";
const PLANES_VALIDOS = ["Plan Black", "Plan Fit", "Plan Smart"];

// Lee la lista actual de inscripciones (si el archivo no existe, devuelve lista vacía)
async function leerInscripciones() {
    try {
        return JSON.parse(await fs.readFile(ARCHIVO_INSCRIPCIONES, "utf-8"));
    } catch {
        return [];
    }
}

app.post("/api/inscripcion", async (req, res) => {
    try {
        const { nombre, telefono, correo, plan, horario, objetivo, comentarios } = req.body;

        // Validación en el servidor (nunca confiar solo en la del navegador)
        const texto = valor => (typeof valor === "string" ? valor.trim() : "");
        const digitos = texto(telefono).replace(/\D/g, "");

        if (texto(nombre).length < 3 ||
            digitos.length < 10 || digitos.length > 15 ||
            !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(texto(correo)) ||
            !PLANES_VALIDOS.includes(plan) ||
            !texto(horario) || !texto(objetivo)) {
            return res.status(400).json({ message: "Revisa los datos del formulario e inténtalo de nuevo." });
        }

        // Registro que se guarda (con límites de longitud)
        const inscripcion = {
            id: Date.now(),
            fecha: new Date().toISOString(),
            nombre: texto(nombre).slice(0, 80),
            telefono: texto(telefono).slice(0, 20),
            correo: texto(correo).slice(0, 100),
            plan,
            horario: texto(horario).slice(0, 60),
            objetivo: texto(objetivo).slice(0, 60),
            comentarios: texto(comentarios).slice(0, 400)
        };

        const lista = await leerInscripciones();
        lista.push(inscripcion);
        await fs.writeFile(ARCHIVO_INSCRIPCIONES, JSON.stringify(lista, null, 2), "utf-8");

        res.json({ ok: true, message: "Inscripción registrada." });

    } catch (error) {
        console.error("ERROR INSCRIPCIÓN:", error.message);
        res.status(500).json({ message: "No pudimos guardar tu inscripción. Inténtalo nuevamente." });
    }
});


/* =====================================================
   RUTINAS Y SOLICITUDES DE COACHES
===================================================== */
const ARCHIVO_RUTINAS = "./rutinas.json";
const ARCHIVO_COACHES = "./coaches.json";
async function leerLista(ruta) {
    try { return JSON.parse(await fs.readFile(ruta, "utf-8")); }
    catch { return []; }
}
const textoSeguro = valor => typeof valor === "string" ? valor.trim() : "";

app.get("/api/rutinas", async (req, res) => {
    try { res.json(await leerLista(ARCHIVO_RUTINAS)); }
    catch { res.status(500).json({ message: "No se pudieron cargar las rutinas." }); }
});

app.post("/api/rutinas", async (req, res) => {
    try {
        const { nombre, grupoMuscular, nivel, ejercicios, notas } = req.body;
        const grupos = ["Pecho", "Espalda", "Piernas", "Glúteos", "Hombros", "Bíceps", "Tríceps", "Abdomen", "Cuerpo completo"];
        const niveles = ["Principiante", "Intermedio", "Avanzado"];
        if (textoSeguro(nombre).length < 3 || !grupos.includes(grupoMuscular) || !niveles.includes(nivel) || !Array.isArray(ejercicios) || ejercicios.length < 1 || ejercicios.length > 20) {
            return res.status(400).json({ message: "Completa los datos de la rutina correctamente." });
        }
        const listaEjercicios = ejercicios.map(e => ({
            nombre: textoSeguro(e.nombre).slice(0, 80),
            series: Number(e.series),
            repeticiones: textoSeguro(e.repeticiones).slice(0, 20)
        }));
        if (listaEjercicios.some(e => e.nombre.length < 2 || !Number.isInteger(e.series) || e.series < 1 || e.series > 20 || !e.repeticiones)) {
            return res.status(400).json({ message: "Revisa los ejercicios, series y repeticiones." });
        }
        const rutina = { id: Date.now(), fecha: new Date().toISOString(), nombre: textoSeguro(nombre).slice(0, 70), grupoMuscular, nivel, ejercicios: listaEjercicios, notas: textoSeguro(notas).slice(0, 300) };
        const lista = await leerLista(ARCHIVO_RUTINAS); lista.push(rutina);
        await fs.writeFile(ARCHIVO_RUTINAS, JSON.stringify(lista, null, 2), "utf-8");
        res.json({ ok: true, message: "Rutina guardada correctamente.", rutina });
    } catch (error) { console.error("ERROR RUTINA:", error.message); res.status(500).json({ message: "No se pudo guardar la rutina." }); }
});

app.post("/api/coaches", async (req, res) => {
    try {
        const { nombre, correo, telefono, especialidad, experiencia, descripcion } = req.body;
        const especialidades = ["Musculación", "Entrenamiento funcional", "Entrenamiento personal", "Preparación física", "Nutrición deportiva", "Otra"];
        const experiencias = ["Sin experiencia profesional", "Menos de 1 año", "1 a 3 años", "4 a 6 años", "Más de 6 años"];
        const digitos = textoSeguro(telefono).replace(/\D/g, "");
        if (textoSeguro(nombre).length < 3 || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(textoSeguro(correo)) || digitos.length < 10 || digitos.length > 15 || !especialidades.includes(especialidad) || !experiencias.includes(experiencia)) {
            return res.status(400).json({ message: "Revisa los datos del formulario." });
        }
        const coach = { id: Date.now(), fecha: new Date().toISOString(), nombre: textoSeguro(nombre).slice(0, 80), correo: textoSeguro(correo).slice(0, 100), telefono: textoSeguro(telefono).slice(0, 20), especialidad, experiencia, descripcion: textoSeguro(descripcion).slice(0, 400) };
        const lista = await leerLista(ARCHIVO_COACHES); lista.push(coach);
        await fs.writeFile(ARCHIVO_COACHES, JSON.stringify(lista, null, 2), "utf-8");
        res.json({ ok: true, message: "Tu solicitud fue enviada correctamente." });
    } catch (error) { console.error("ERROR COACH:", error.message); res.status(500).json({ message: "No se pudo enviar la solicitud." }); }
});

app.listen(PORT, () => {
    console.log(`GYM+ activo en http://localhost:${PORT}`);
});
