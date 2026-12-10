# Instrucciones para agentes

Valen igual para un chat en local que para uno en la nube. Claude Code las lee a través de `CLAUDE.md`; Codex y otros agentes, directamente.

## Dónde trabajar

- **En local**, la raíz es `C:/dev/GitHub/dmorenof/sdk-generator`, con un clon de cada repositorio de la organización `sdk-generator`: generador, runtime, typed-array y los SDK. Usa el clon que ya existe. Si necesitas otro checkout, crea un worktree temporal dentro de esa raíz. Los scripts temporales, montajes de Docker, cachés y resultados de pruebas van en `C:/dev/Docker`, nunca dentro de un repositorio.
- **En la nube** solo tienes este repositorio. Si necesitas otro de la organización (por ejemplo el runtime para probar un cambio de esta librería), clónalo en una carpeta temporal fuera de este repositorio y bórralo al terminar. No dependas del ordenador del titular.
- En los dos casos, comprueba la raíz Git, los scripts y los montajes de Docker de cada repositorio antes de ejecutar comandos.

## Ramas, PRs y publicación

- Una tarea, una rama y un PR. No mezcles tareas distintas en la misma rama.
- No abras un PR que dependa de una versión aún no publicada de otro repositorio. Prepáralo y pruébalo contra su rama, y ábrelo cuando esa versión esté publicada.
- `VERSION` solo cambia para una publicación que el titular haya aprobado, con el trabajo terminado y probado. Fusionar ese cambio en la rama principal publica.
- No se publican versiones intermedias: una línea de trabajo, una publicación.
- Orden de publicación entre repositorios: typed-array, runtime, generador y, al final, los SDK. Nada de lo publicado depende de una rama.
- Antes de decir que algo está publicado, comprueba el tag inmutable, la GitHub Release y que el workflow terminó. Nunca muevas un tag existente.
- Al terminar, borra las ramas temporales de la tarea, locales y remotas, cuando su trabajo esté integrado o descartado expresamente. Tras un *squash merge*, confirma que el PR se integró con el último commit de la rama. Retira los worktrees con `git worktree remove` y deja cada clon en su rama estable. No toques ramas ni trabajo ajenos a la tarea.
- Borra los `.md` de trabajo (notas, revisiones, informes intermedios) que no formen parte de la documentación del proyecto.

## Autoría

- Ningún commit, PR ni documento menciona a Claude, Codex ni otra IA como autor o coautor: sin `Co-Authored-By` de IA y sin pies del tipo «Generated with».

## Diseño

- Antes de cambiar el diseño, explícaselo al titular con código real: cómo está hoy y cómo quedaría. No lo implementes sin su visto bueno.
- Lo ya decidido no se reabre si el titular no lo pide.
- Esta librería tipa las colecciones del runtime y de los SDK. Si se queda corta para ellos, se mejora aquí; no se reimplementa fuera.
- Mantén la compatibilidad con PHP 8.0 y la librería sin dependencias.

## Pruebas y seguimiento

- Un trabajo no está terminado hasta que está documentado: además del CHANGELOG, la documentación de uso (README y `docs/`) explica cómo se usa lo nuevo o lo que cambia, con ejemplos.
- Valida con las pruebas adecuadas, la CI y un smoke de instalación. Un cambio que toca lo que usa el runtime se prueba contra la CI del runtime antes de publicar esta librería.
- Actualiza `pendientes.md`, si existe, con lo que de verdad falta, sin duplicar el CHANGELOG.

## Simplicidad y reutilización

- Aplica la revisión y responsabilidad técnica descritas en https://gestycontrol.com/servicios/inteligencia-artificial/ y la regla expresa del titular: reutilizar código y herencia; no reinventar capacidades disponibles.
- Evita nuevas capas, fábricas o envoltorios sin una necesidad comprobada. Simplifica con pruebas de comportamiento y conserva la compatibilidad pública salvo decisión explícita.
