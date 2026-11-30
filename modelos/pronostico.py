import json
from http.server import BaseHTTPRequestHandler, HTTPServer

import numpy as np
from scipy.special import expit
from sklearn.ensemble import RandomForestRegressor


PASOS = 3
OCULTAS = 4


class Lstm:
    def __init__(self):
        rng = np.random.default_rng(2026)
        self.pesos = rng.normal(0, 0.25, (1 + OCULTAS, 4 * OCULTAS))
        self.sesgo = np.zeros(4 * OCULTAS)
        self.sesgo[OCULTAS:2 * OCULTAS] = 1
        self.salida = rng.normal(0, 0.25, (OCULTAS, 1))
        self.nivel = 0.0

    def secuencia(self, ventanas):
        oculto = np.zeros((len(ventanas), OCULTAS))
        memoria = np.zeros_like(oculto)
        estados = []
        for paso in ventanas.T:
            entrada = np.column_stack((paso, oculto))
            a, b, d, g = np.hsplit(entrada @ self.pesos + self.sesgo, 4)
            escribir, retener, mostrar, candidato = expit(a), expit(b), expit(d), np.tanh(g)
            anterior = memoria
            memoria = retener * anterior + escribir * candidato
            tanh_memoria = np.tanh(memoria)
            oculto = mostrar * tanh_memoria
            estados.append((entrada, escribir, retener, mostrar, candidato, anterior, tanh_memoria))
        return oculto, estados

    def ajustar(self, ventanas, metas):
        self.nivel = float(metas.mean())
        for _ in range(160):
            oculto, estados = self.secuencia(ventanas)
            delta = (oculto @ self.salida + self.nivel - metas[:, None]) / len(metas)
            del_oculto = delta @ self.salida.T
            del_memoria = np.zeros_like(oculto)
            del_pesos = np.zeros_like(self.pesos)
            del_sesgo = np.zeros_like(self.sesgo)
            for entrada, escribir, retener, mostrar, candidato, anterior, tanh_memoria in reversed(estados):
                del_memoria += del_oculto * mostrar * (1 - tanh_memoria ** 2)
                del_compuertas = np.column_stack((
                    del_memoria * candidato * escribir * (1 - escribir),
                    del_memoria * anterior * retener * (1 - retener),
                    del_oculto * tanh_memoria * mostrar * (1 - mostrar),
                    del_memoria * escribir * (1 - candidato ** 2),
                ))
                del_pesos += entrada.T @ del_compuertas
                del_sesgo += del_compuertas.sum(axis=0)
                del_oculto = (del_compuertas @ self.pesos.T)[:, 1:]
                del_memoria *= retener
            tasa = 0.15
            self.salida -= tasa * (oculto.T @ delta)
            self.nivel -= tasa * float(delta.sum())
            self.pesos -= tasa * del_pesos
            self.sesgo -= tasa * del_sesgo

    def estimar(self, ventana):
        oculto, _ = self.secuencia(ventana)
        return float((oculto @ self.salida).item() + self.nivel)


def proyectar(historial, factores):
    if np.count_nonzero(historial) < 4:
        return None

    escala = max(historial)
    serie = np.asarray(historial, dtype=float) / escala
    ventanas = np.lib.stride_tricks.sliding_window_view(serie, PASOS + 1)
    entradas, metas = ventanas[:, :PASOS], ventanas[:, PASOS]
    bosque = RandomForestRegressor(n_estimators=32, max_depth=3, random_state=2026)
    bosque.fit(entradas, metas)
    lstm = Lstm()
    lstm.ajustar(entradas, metas)

    historia = serie.tolist()
    pronostico = []
    for factor in factores:
        ventana = np.array([historia[-PASOS:]])
        combinado = max(0, (float(bosque.predict(ventana)[0]) + lstm.estimar(ventana)) / 2)
        historia.append(combinado)
        pronostico.append(round(combinado * escala * factor, 2))
    return pronostico[1:]


class Servicio(BaseHTTPRequestHandler):
    def responder(self, codigo, datos):
        contenido = json.dumps(datos, allow_nan=False).encode()
        self.send_response(codigo)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(contenido)))
        self.end_headers()
        self.wfile.write(contenido)

    def do_GET(self):
        self.responder(200 if self.path == "/salud" else 404, {})

    def do_POST(self):
        if self.path != "/pronostico":
            self.responder(404, {})
            return
        try:
            tamano = int(self.headers.get("Content-Length", "0"))
            if not 0 < tamano <= 65536:
                raise ValueError()
            series = json.loads(self.rfile.read(tamano))
            if not isinstance(series, list) or not 1 <= len(series) <= 48:
                raise ValueError()
            resultado = []
            for fila in series:
                historial = np.asarray(fila["historial"], dtype=float)
                factores = np.asarray(fila["factores"], dtype=float)
                if (historial.shape != (12,) or factores.shape != (4,) or
                        not np.isfinite(historial).all() or not np.isfinite(factores).all() or
                        np.any(historial < 0) or np.any(factores <= 0)):
                    raise ValueError()
                resultado.append(proyectar(historial, factores))
        except (KeyError, TypeError, ValueError):
            self.responder(422, {"error": "Se esperan doce meses y cuatro factores positivos por producto"})
            return
        self.responder(200, resultado)


if __name__ == "__main__":
    HTTPServer(("0.0.0.0", 8000), Servicio).serve_forever()
