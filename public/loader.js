/**
 * Direchentt Tools - Dynamic Script Loader
 * 
 * Este script se carga en todas las tiendas y consulta dinámicamente
 * qué playbooks están activos para cargar sus scripts correspondientes.
 * 
 * Una vez registrado en Partners Portal, este es el ÚNICO script que
 * el merchant necesita tener instalado. Todo lo demás se carga automáticamente.
 */

(function () {
  'use strict';

  // Verificar que estamos en Tiendanube y que LS está disponible
  if (typeof LS === 'undefined' || !LS.store) {
    console.warn('Direchentt Tools: LS object not found, skipping loader');
    return;
  }

  var storeId = LS.store;
  var apiUrl = 'https://nonincriminatory-untraveled-abraham.ngrok-free.dev/api/active-scripts.php?store_id=' + storeId;

  // IMPORTANTE: Cuando cambies de sesión de ngrok, actualizá esta URL

  console.log('[Direchentt] Loading active scripts for store:', storeId);

  // Obtener lista de scripts activos
  fetch(apiUrl)
    .then(function (response) {
      if (!response.ok) {
        throw new Error('HTTP ' + response.status);
      }
      return response.json();
    })
    .then(function (scripts) {
      if (!Array.isArray(scripts) || scripts.length === 0) {
        console.log('[Direchentt] No active scripts for this store');
        return;
      }

      console.log('[Direchentt] Loading ' + scripts.length + ' script(s):', scripts);

      // Cargar cada script
      scripts.forEach(function (script) {
        var scriptTag = document.createElement('script');
        scriptTag.src = script.src;
        scriptTag.async = true;
        scriptTag.setAttribute('data-direchentt-script', script.name);

        scriptTag.onload = function () {
          console.log('[Direchentt] ✓ Loaded:', script.name);
        };

        scriptTag.onerror = function () {
          console.error('[Direchentt] ✗ Failed to load:', script.name);
        };

        document.body.appendChild(scriptTag);
      });
    })
    .catch(function (error) {
      console.error('[Direchentt] Error loading scripts:', error);
    });
})();
