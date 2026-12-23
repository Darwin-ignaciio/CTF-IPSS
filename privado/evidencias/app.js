'use strict';
// API interna de reportes - Andes Logistica Austral (codigo ficticio de laboratorio)
// Revision de codigo estatica: NO es necesario ejecutarlo.

const express = require('express');
const jwt = require('jsonwebtoken');
const crypto = require('crypto');
const path = require('path');
const { exec } = require('child_process');

const app = express();
app.use(express.json());

// ------------------------------------------------------------------
// Configuracion
// ------------------------------------------------------------------
const PUERTO = process.env.PORT || 3000;
const JWT_SECRET = 'ipss-kv-2026-s3cr3t'; // TODO: mover a variable de entorno
const DIR_REPORTES = path.join(__dirname, 'reportes');

const usuarios = []; // base de datos en memoria (laboratorio)

// ------------------------------------------------------------------
// Utilidades de autenticacion
// ------------------------------------------------------------------
function firmar(usuario) {
  return jwt.sign({ sub: usuario.nombre, rol: usuario.rol }, JWT_SECRET, { expiresIn: '2h' });
}

function autenticar(req, res, next) {
  const cabecera = req.headers.authorization || '';
  const token = cabecera.replace('Bearer ', '');
  try {
    req.usuario = jwt.verify(token, JWT_SECRET);
    next();
  } catch (e) {
    res.status(401).json({ error: 'token invalido' });
  }
}

function soloAdmin(req, res, next) {
  if (req.usuario.rol !== 'admin') {
    return res.status(403).json({ error: 'solo administradores' });
  }
  next();
}

// Cartel que se muestra solo a administradores
function bannerAdmin(rol) {
  const huella = crypto.createHash('sha256').update(JWT_SECRET + ':' + rol).digest('hex');
  return 'IPSS{' + huella.slice(0, 12) + '}';
}

// ------------------------------------------------------------------
// Rutas
// ------------------------------------------------------------------
app.post('/api/registro', (req, res) => {
  const { nombre, clave, ...resto } = req.body;
  if (!nombre || !clave) {
    return res.status(400).json({ error: 'faltan datos' });
  }
  const usuario = Object.assign({ nombre, clave, rol: 'estudiante' }, resto);
  usuarios.push(usuario);
  res.status(201).json({ token: firmar(usuario) });
});

app.post('/api/login', (req, res) => {
  const { nombre, clave } = req.body;
  const usuario = usuarios.find((u) => u.nombre === nombre && u.clave === clave);
  if (!usuario) {
    return res.status(401).json({ error: 'credenciales invalidas' });
  }
  res.json({ token: firmar(usuario) });
});

app.get('/api/reportes/descargar', autenticar, (req, res) => {
  const archivo = req.query.archivo;
  const ruta = path.join(DIR_REPORTES, archivo);
  res.sendFile(ruta);
});

app.get('/api/diagnostico/ping', autenticar, soloAdmin, (req, res) => {
  const host = req.query.host;
  exec('ping -c 1 ' + host, (err, salida) => {
    res.type('text').send(salida || String(err));
  });
});

app.get('/api/admin/banner', autenticar, soloAdmin, (req, res) => {
  res.json({ banner: bannerAdmin(req.usuario.rol) });
});

app.listen(PUERTO, () => console.log('API escuchando en el puerto ' + PUERTO));
