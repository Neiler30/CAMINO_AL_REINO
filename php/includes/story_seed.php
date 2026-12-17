<?php
if(PHP_SAPI!=='cli')exit;
return json_decode(<<<'JSON'
[
  {
    "id": "arco",
    "level": 6,
    "actor": "noe",
    "internal": "Un arco para todos",
    "title": "Un arco para todos",
    "refs": "Génesis 9:8–17",
    "type": "knowledge",
    "reward": "shield",
    "amount": 1,
    "state": "published",
    "side": "auto",
    "trigger": "passed",
    "motion": "idle",
    "scene": "ark",
    "steps": [
      {
        "kind": "saludo",
        "text": "¡Mira ese arcoíris! Allí, junto al arca, está Noé. Acerquémonos un poco."
      },
      {
        "kind": "relato",
        "text": "Al terminar el diluvio, Dios habló con Noé y sus hijos. El arco sería la señal de un pacto. Fíjate en quiénes estaban incluidos."
      },
      {
        "kind": "pregunta",
        "text": "¿A quiénes alcanzaba la promesa de Dios?",
        "options": [
          "Solo a Noé, sus hijos y sus familias",
          "A sus descendientes y a todos los seres vivos"
        ],
        "correct": 1,
        "yes": "¡Eso es! Hasta las aves que salieron del arca estaban incluidas en el pacto.",
        "no": "Noé y sus hijos oyeron la promesa. ¿Y sabes qué más? También incluía a sus descendientes y a todos los seres vivos."
      },
      {
        "kind": "ensenanza",
        "text": "Dios se comprometió a no volver a destruir toda vida con un diluvio. Al repetir «todo ser viviente», el relato nos invita a mirar más allá de una sola familia."
      },
      {
        "kind": "despedida",
        "text": "¡Qué bien que nos detuvimos aquí! Vamos, todavía nos queda mucho camino por descubrir."
      }
    ],
    "narration": 2
  },
  {
    "id": "promesa",
    "level": 17,
    "actor": "abraham",
    "internal": "Un destino por descubrir",
    "title": "Un destino por descubrir",
    "refs": "Génesis 12:1–3 y Hebreos 11:8",
    "type": "identity",
    "reward": "wisdom",
    "amount": 10,
    "state": "published",
    "side": "auto",
    "trigger": "passed",
    "motion": "idle",
    "scene": "canaan",
    "steps": [
      {
        "kind": "saludo",
        "text": "¿Ves esas tiendas? Alguien se detuvo aquí después de dejar su tierra. Vamos a descubrir quién es."
      },
      {
        "kind": "relato",
        "text": "Dios le pidió que dejara la casa de su padre para ir a una tierra que le mostraría. Por medio de él serían bendecidas todas las familias de la tierra."
      },
      {
        "kind": "pregunta",
        "text": "¿Quién se puso en marcha sin saber adónde iba?",
        "options": [
          "Abraham",
          "Moisés"
        ],
        "correct": 0,
        "yes": "¡Es Abraham! Reconociste la promesa que lo acompañó al salir de su tierra.",
        "no": "Los dos emprendieron grandes viajes. La pista de las familias de la tierra nos lleva a Abraham."
      },
      {
        "kind": "ensenanza",
        "text": "Hebreos destaca un detalle de la fe de Abraham. Dio el primer paso porque confió en quien lo llamó, aun sin conocer el destino."
      },
      {
        "kind": "despedida",
        "text": "Nos toca dar otro paso. ¿Seguimos?"
      }
    ],
    "narration": 2
  },
  {
    "id": "hermano",
    "level": 28,
    "actor": "jose",
    "internal": "En lugar de su hermano",
    "title": "En lugar de su hermano",
    "refs": "Génesis 37:26–28, 44:30–34 y 45:1–5",
    "type": "conversation",
    "reward": "none",
    "amount": 0,
    "state": "published",
    "side": "auto",
    "trigger": "passed",
    "motion": "idle",
    "scene": "egypt",
    "steps": [
      {
        "kind": "saludo",
        "text": "¡Hemos llegado a Egipto! Mira a José. ¿Recuerdas lo que hicieron sus hermanos cuando era joven?"
      },
      {
        "kind": "relato",
        "text": "Judá había propuesto vender a José. Años después, ese mismo hermano se ofreció a quedarse como esclavo en lugar de Benjamín. ¡Qué cambio!"
      },
      {
        "kind": "ensenanza",
        "text": "Antes, Judá dejó que se llevaran a un hermano. Ahora estaba dispuesto a dar su libertad por otro. Justo después de escucharlo, José reveló quién era."
      },
      {
        "kind": "despedida",
        "text": "Cuando vuelvas a leer esta historia, piensa en lo que José acababa de oír. ¡Sigamos!"
      }
    ],
    "narration": 2
  },
  {
    "id": "mana",
    "level": 39,
    "actor": "moises",
    "internal": "Un llamado en el desierto",
    "title": "Un llamado en el desierto",
    "refs": "Éxodo 3:1–12 y 4:1–17",
    "type": "identity",
    "reward": "half",
    "amount": 1,
    "state": "published",
    "side": "auto",
    "trigger": "passed",
    "motion": "idle",
    "scene": "bush",
    "steps": [
      {
        "kind": "saludo",
        "text": "¡Espera! ¿Ves esas llamas? Un pastor se acercó a esa zarza porque ardía sin consumirse."
      },
      {
        "kind": "relato",
        "text": "Dios lo llamó por su nombre y le pidió volver a Egipto. Tenía que presentarse ante el faraón y sacar de allí al pueblo de Israel."
      },
      {
        "kind": "pregunta",
        "text": "¿Quién recibió ese llamado junto a la zarza?",
        "options": [
          "Moisés",
          "Abraham"
        ],
        "correct": 0,
        "yes": "¡Muy bien! Es Moisés. Dios escuchó el clamor de Israel y lo envió a hablar con el faraón.",
        "no": "Los dos recibieron un llamado. La pista está en la zarza y en la misión de volver a Egipto. ¡Es Moisés!"
      },
      {
        "kind": "ensenanza",
        "text": "Moisés preguntó quién era él para ir ante el faraón. Fíjate en la respuesta de Dios. Le aseguró que lo acompañaría. Podemos dar un paso de confianza aun cuando nos sintamos incapaces."
      },
      {
        "kind": "despedida",
        "text": "¡Qué bien que nos detuvimos aquí! Vamos, todavía nos queda mucho camino por descubrir."
      }
    ],
    "narration": 2
  },
  {
    "id": "becerro",
    "level": 53,
    "actor": "aaron",
    "internal": "Dos versiones de un día",
    "title": "Dos versiones de un día",
    "refs": "Éxodo 32:1–6 y 32:21–24",
    "type": "reflection",
    "reward": "wisdom",
    "amount": 10,
    "state": "published",
    "side": "auto",
    "trigger": "passed",
    "motion": "idle",
    "scene": "sinai",
    "steps": [
      {
        "kind": "saludo",
        "text": "Estamos al pie del Sinaí. Mira a Aarón. Vamos a comparar lo que hizo con lo que después le contó a Moisés."
      },
      {
        "kind": "relato",
        "text": "Primero, el relato cuenta que Aarón recogió el oro y le dio forma. Después, al explicar lo ocurrido, dijo que echó el oro al fuego y salió el becerro."
      },
      {
        "kind": "pregunta",
        "text": "¿Qué queda en segundo plano en la explicación de Aarón?",
        "options": [
          "La impaciencia del pueblo",
          "Su participación al dar forma al becerro"
        ],
        "correct": 1,
        "yes": "¡Buena observación! Al contar lo ocurrido, Aarón dejó fuera el trabajo de sus propias manos.",
        "no": "Aarón sí habló de la presión del pueblo. Lo que apenas aparece en su explicación es cómo él mismo dio forma al becerro."
      },
      {
        "kind": "ensenanza",
        "text": "Comparar las acciones con el relato de quien las hizo nos ayuda a notar lo que falta. ¿Cómo contamos nuestra parte cuando algo sale mal?"
      },
      {
        "kind": "despedida",
        "text": "¡Qué bien que nos detuvimos aquí! Vamos, todavía nos queda mucho camino por descubrir."
      }
    ],
    "narration": 2
  },
  {
    "id": "escuchar",
    "level": 72,
    "actor": "aaron",
    "internal": "Cuando Moisés escuchó",
    "title": "Cuando Moisés escuchó",
    "refs": "Levítico 10:1–3 y 10:16–20",
    "type": "conversation",
    "reward": "none",
    "amount": 0,
    "state": "published",
    "side": "auto",
    "trigger": "passed",
    "motion": "idle",
    "scene": "tent",
    "steps": [
      {
        "kind": "saludo",
        "text": "Aquí está Aarón, junto al santuario. Hoy vamos a detenernos en un momento doloroso para su familia."
      },
      {
        "kind": "relato",
        "text": "Dos de sus hijos habían muerto. Moisés se enojó al saber que los otros dos habían quemado la ofrenda. Aarón le preguntó si habría agradado a Dios que él comiera de ella en un día así."
      },
      {
        "kind": "ensenanza",
        "text": "Moisés escuchó la explicación de Aarón y quedó satisfecho. En este episodio, su preocupación por cumplir la instrucción dejó espacio para escuchar a quien estaba de duelo."
      },
      {
        "kind": "despedida",
        "text": "Llevémonos esa pregunta. Antes de juzgar, ¿nos hemos detenido a escuchar?"
      }
    ],
    "narration": 2
  }
]
JSON,true,512,JSON_THROW_ON_ERROR);
