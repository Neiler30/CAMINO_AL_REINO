<section id="editor" hidden>
<form id="ns-compose">
<input type="hidden" name="id"><input type="hidden" name="revision">
<header class="ns-heading"><h2 id="ns-title">Crear modal</h2><button type="button" data-cancel>Cancelar</button></header>
<div class="ns-split">
<div class="ns-column">
<fieldset><legend>1 · Contenido</legend>
<label>Plantilla<select id="ns-preset"><option value="">Personalizado</option>
<?php foreach ($templates as $i=>[$label]): ?><option value="<?= $i ?>"><?= $h($label) ?></option><?php endforeach ?>
</select></label>
<label>Etiqueta<input name="category" maxlength="40" placeholder="Aviso del Reino"></label>
<label>Título<input name="titulo" maxlength="160" required placeholder="¿Qué quieres anunciar?"></label>
<label>Mensaje<textarea name="mensaje" maxlength="3000" rows="4" required placeholder="Explica la novedad y cómo participar."></textarea></label>
<small id="ns-length"></small>
<label>Al tocar el botón<select name="destination">
<?php foreach ($destinations as $slug=>$label): ?><option value="<?= $slug ?>"><?= $h($label) ?></option><?php endforeach ?>
</select></label>
<label hidden>Evento<select name="evento_id"><option value="">Elige el evento</option>
<?php foreach ($events as $event): ?><option value="<?= (int)$event['id'] ?>"><?= $h($event['nombre']) ?></option><?php endforeach ?>
</select></label>
</fieldset>
<fieldset><legend>2 · Ilustración</legend>
<div class="ns-art">
<?php foreach ($covers as $path=>$label): ?>
<button type="button" title="<?= $h($label) ?>" data-art="<?= $h($path) ?>"><img loading="lazy" src="<?= $h(modal_image($path,'../')) ?>" alt="<?= $h($label) ?>"></button>
<?php endforeach ?>
</div>
<label>Subir portada<input id="ns-upload" type="file" accept="image/jpeg,image/png,image/webp"></label>
<small>PNG, JPG o WebP · Mejor en formato panorámico. La optimizamos antes de guardar.</small>
<details id="ns-url"><summary>Usar un enlace de imagen</summary><input aria-label="URL de portada" name="imagen" maxlength="255" placeholder="https://…"></details>
</fieldset>
<fieldset><legend>3 · Cuándo mostrarlo</legend>
<label>Frecuencia<select name="modo_envio"><option value="login">En cada entrada al juego</option><option value="once">Una vez por cuenta</option></select></label>
<p>Todos los jugadores · Hora de Colombia</p>
<div class="ns-pair">
<label>Inicio opcional<input type="datetime-local" name="scheduled_at"></label>
<label>Cierre opcional<input type="datetime-local" name="expires_at"></label>
</div>
<div class="ns-actions"><button type="button" data-days="1">24 horas</button><button type="button" data-days="4">4 días</button><button type="button" data-days="7">7 días</button><button type="button" data-days="0">Sin cierre</button></div>
<p id="ns-schedule"></p>
</fieldset>
</div>
<aside class="ns-proof">
<div class="ns-heading"><strong>Vista en Inicio</strong><button type="button" data-test>Probar modal</button></div>
<div class="ns-stage"><div class="dispatch manual-notice" id="ns-sample" inert><?php modal_card([], '../'); ?></div></div>
<small id="ns-target"></small>
</aside>
</div>
<footer class="ns-save">
<span role="alert" hidden></span>
<button type="button" data-test>Vista previa</button>
<button type="submit" value="0">Guardar pausado</button>
<button type="submit" value="1" class="gold">Publicar</button>
</footer>
</form>
</section>
<section id="mensajes" hidden>
<div class="ns-heading"><h2>Comunicados</h2><button id="ns-pending">Programados</button></div>
<div id="ns-upcoming" hidden></div>
<div class="ns-split">
<form id="ns-direct"><fieldset><legend>Mensaje directo</legend>
<p>Se envía una vez a las cuentas elegidas. Para crear un aviso recurrente usa Modales.</p>
<label>Destinatario<select name="recipient" required><option value="">Elegir destinatario</option><option value="all">Todos los jugadores</option>
<?php foreach($players as $player): ?><option value="<?= (int)$player['id'] ?>"><?= $h($player['username']) ?> · #<?=$player['id']?></option><?php endforeach ?>
</select></label>
<label>Formato<select name="type"><option value="text">Texto</option><option value="image">Imagen</option></select></label>
<div data-text>
<label>Título<input name="title" maxlength="160" placeholder="Mensaje del Reino"></label>
<label>Mensaje<textarea name="body" rows="4" maxlength="2000"></textarea></label>
<div class="ns-pair"><label>Color inicial<input name="gStart" type="color" value="#165f90"></label><label>Color final<input name="gEnd" type="color" value="#102c50"></label></div>
</div>
<div data-image hidden>
<label>Subir imágenes<input name="pictures" type="file" accept="image/jpeg,image/png,image/webp" multiple></label>
<small>Cada imagen se enviará como un mensaje independiente.</small>
<label>O usar un enlace<input name="url" type="url" placeholder="https://…"></label>
</div>
<label>Enlazar a un evento<select name="evento_id"><option value="">Sin evento</option>
<?php foreach ($events as $event): ?><option value="<?= (int)$event['id'] ?>"><?= $h($event['nombre']) ?></option><?php endforeach ?>
</select></label>
<label>Enviar desde (hora de Colombia)<input type="datetime-local" name="when"></label>
<label class="ns-check"><input type="checkbox" name="on_login"> Mostrar al entrar al juego</label>
<button class="gold">Enviar comunicado</button><p role="status"></p>
</fieldset></form>
<aside class="ns-proof"><strong>Vista previa</strong><div id="ns-bubble"></div></aside>
</div>
</section>
<dialog id="ns-confirm"><form method="dialog"><h3></h3><p></p><div class="ns-actions"><button value="no" autofocus>Cancelar</button><button value="yes" class="gold">Confirmar</button></div></form></dialog>
