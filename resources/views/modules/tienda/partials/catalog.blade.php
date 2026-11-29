<section class="tusne-catalog ref-catalog" id="tusneCatalog" aria-labelledby="catalogResultsTitle">
  <div class="ref-catalog-heading">
    <div>
      <p class="ref-catalog-kicker">Catálogo de trámites</p>
      <h2><span>Elige tu trámite.</span><em>Y págalo aquí.</em></h2>
    </div>
    <p class="ref-catalog-intro">Cada concepto incluye su descripción y la oficina responsable. Consulta los conceptos publicados para Posgrado.</p>
  </div>
  <div class="catalog-office" id="catalogOfficeControls" hidden><label for="catalogOffice">Oficina responsable</label> <select id="catalogOffice" disabled><option value="">Cargando oficinas…</option></select></div>
  <button class="detail-button" id="catalogRetry" type="button" hidden>Reintentar</button>
  <p id="catalogStatus" role="status" aria-live="polite">Cargando catálogo…</p>
  <div class="ref-catalog-toolbar">
    <h3 id="catalogResultsTitle">Todos los conceptos</h3>
    <nav class="store-category-chips" id="storeCategoryChips" aria-label="Filtrar conceptos por categoría"></nav>
    <strong id="visibleConceptCount" aria-live="polite">0 opciones visibles</strong>
  </div>
  <div class="tusne-results" id="tusneResults"></div>
  <div class="catalog-empty" id="tusneEmpty" hidden><span>⌕</span><h3>No encontramos trámites</h3><p>Prueba otra búsqueda o vuelve a mostrar todas las categorías.</p><button class="btn" id="clearCatalogFilters" type="button">Limpiar filtros</button></div>
  <div class="store-show-all"><button type="button" id="storeShowAll">Ver todos los conceptos</button></div>
</section>
<dialog class="concept-dialog" id="conceptDialog" aria-labelledby="conceptDialogTitle"><button class="dialog-close" id="conceptDialogClose" type="button" aria-label="Cerrar detalle">×</button><div id="conceptDialogContent"></div></dialog>

