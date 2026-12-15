# Componentes de terceros

Los avisos siguientes corresponden a bibliotecas, no conceden una licencia
general sobre el código propio de CCSM. El repositorio no declara actualmente
una licencia general de la aplicación: los términos de uso, soporte y
redistribución del código propio deben acordarse con su titular.

## Bibliotecas incluidas

- Bootstrap 5.3.8 — MIT — Copyright (c) 2011-2025 The Bootstrap Authors.
  Fuente del aviso: https://github.com/twbs/bootstrap/blob/v5.3.8/LICENSE
- Bootstrap Icons 1.13.1 — MIT — Copyright (c) 2019-2024 The Bootstrap Authors.
  Fuente del aviso: https://github.com/twbs/icons/blob/v1.13.1/LICENSE
- Chart.js 4.5.1 — MIT — Copyright (c) 2014-2024 Chart.js Contributors.
  Fuente del aviso: https://github.com/chartjs/Chart.js/blob/v4.5.1/LICENSE.md
- FPDF 1.9 — Olivier Plathey. Se incluye en el plugin opcional de facturas,
  con los avisos del autor en `plugins/facturas/fpdf/fpdf.php`. Su FAQ autoriza el uso e incorporación en aplicaciones
  comerciales y no comerciales, con o sin modificaciones, sin restricciones
  de uso: https://www.fpdf.org/en/FAQ.php#q1

## MIT License

El siguiente texto se aplica por separado a Bootstrap, Bootstrap Icons y
Chart.js, con los avisos de copyright indicados para cada biblioteca:

```text
Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in
all copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
THE SOFTWARE.
```

## Recursos externos

El layout interno carga Font Awesome Free 6.5.1 mediante cdnjs/Cloudflare.
No se incluye en el ZIP ni se carga en el login o el instalador.
Su distribución distingue iconos (CC BY 4.0), fuentes (SIL OFL 1.1) y código
(MIT): https://fontawesome.com/license/free

Algunas imágenes ausentes pueden recurrir a placehold.co. Las solicitudes
externas dependen de conectividad y de las políticas de sus proveedores.
Bootstrap, Bootstrap Icons y Chart.js se sirven localmente.
