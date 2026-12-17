const response=await fetch(new URL('../../php/api/characters.php',import.meta.url),{cache:'no-store'});
if(!response.ok)throw new Error('No se pudo cargar la colección');
const collection=await response.json();
export const characters=collection.characters;
export const characterCsrf=collection.csrf;
export const characterById=id=>characters.find(c=>c.id===id)||characters[0];
export const art=(id,type='still')=>new URL('../../'+characterById(id).assets[type],import.meta.url).href;
