fetch('data/features.json').then(r=>r.json()).then(data=>{
  const grid = document.getElementById('features-grid');
  if(!grid) return;
  data.features.forEach(f=>{
    const el = document.createElement('div');el.className='card feature fade-in';
    el.innerHTML = `<h4>${f.title}</h4><p>${f.desc}</p>`;
    grid.appendChild(el);
  })
}).catch(()=>{})
