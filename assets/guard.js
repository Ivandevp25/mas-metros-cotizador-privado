(function(){
  function normal(value){return (value||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase()}
  function refresh(root){
    if(!window.MMCData)return;
    var city=normal(root.querySelector('[name="originCity"]').value), cityKey=['bogota','medellin','cali','barranquilla'].find(function(x){return city.indexOf(x)>-1})||'other';
    var selected=root.querySelector('[data-service] .is-on'), service=selected?selected.dataset.value:'';
    root.querySelectorAll('[data-extra]').forEach(function(field){
      var rate=(MMCData.tariffs.extras||[]).find(function(x){return x.id===field.dataset.extra}), available=rate&&(rate.city==='all'||rate.city===cityKey||(service==='national'&&rate.city==='other'));
      field.closest('.mmc-extra').classList.toggle('is-hidden',!available);
      if(!available)field.value=0;
    });
  }
  document.addEventListener('DOMContentLoaded',function(){
    document.querySelectorAll('.mmc').forEach(function(root){
      root.querySelector('[name="originCity"]').addEventListener('input',function(){refresh(root)});
      root.querySelector('[data-service]').addEventListener('click',function(){setTimeout(function(){refresh(root)},0)});
      refresh(root);
    });
  });
})();
