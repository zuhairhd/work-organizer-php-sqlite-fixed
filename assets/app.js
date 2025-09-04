
// Tiny helpers
const $ = (sel, ctx=document) => ctx.querySelector(sel);
const $$ = (sel, ctx=document) => Array.from(ctx.querySelectorAll(sel));

// Tabs
$$('.tabbar button').forEach(btn=>{
  btn.addEventListener('click', e=>{
    $$('.tabbar button').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    const target = btn.dataset.target;
    $$('.section').forEach(s=>s.classList.remove('active'));
    $('#'+target).classList.add('active');
    history.replaceState(null,'',`#${target}`);
  });
});

// Persist selected tab via hash
window.addEventListener('load', ()=>{
  const hash = location.hash?.replace('#','');
  if(hash && $('#'+hash)){
    document.querySelector(`.tabbar button[data-target="${hash}"]`)?.click();
  } else {
    document.querySelector(`.tabbar button`).click();
  }
});

// Generic form submit via fetch to actions.php
$$('form[data-ajax]').forEach(form=>{
  form.addEventListener('submit', async (e)=>{
    e.preventDefault();
    const fd = new FormData(form);
    const res = await fetch('actions.php', { method:'POST', body: fd });
    const html = await res.text();
    // naive refresh of the whole section
    const target = form.closest('.section').id;
    location.hash = '#'+target;
    location.reload();
  });
});
