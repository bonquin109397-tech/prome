<section class="generator-layout">
  <article class="generator-form glass-card">
    <form id="prForm"><?= csrf_field() ?>
      <div class="mt-1"><label class="form-label">Exam Name</label><input class="form-control" name="exam_name" required></div>
      <div class="field-row mt-3">
        <div><label class="form-label">ID Confirmation</label><select class="form-select" name="id_confirmed" required><option value="">Select</option><option>CONFIRMED</option><option>NOT CONFIRMED</option></select></div>
        <div><label class="form-label">Cell Phone Location</label><select class="form-select" name="phone_location" required><option value="">Select</option><option>WITH CANDIDATE</option><option>OUTSIDE REACH</option><option>NOT CONFIRMED</option></select></div>
      </div>
      <div class="field-row mt-3">
        <div><label class="form-label">Security Scan</label><select class="form-select" name="security_scan" required><option value="">Select</option><option>CONFIRMED</option><option>NOT CONFIRMED</option></select></div>
        <div><label class="form-label">Camera View</label><select class="form-select" name="camera_view" required><option value="">Select</option><option>CONFIRMED</option><option>NOT CONFIRMED</option></select></div>
      </div>
      <div class="field-row mt-3">
        <div><label class="form-label">Third Party, Pets or Children</label><select class="form-select" name="third_party" required><option value="">Select</option><option>NONE VISIBLE</option><option>VISIBLE</option><option>NOT CONFIRMED</option></select></div>
        <div><label class="form-label">Exam Launch Time</label><input class="form-control" name="launch_time" type="datetime-local"></div>
      </div>
      <button class="btn btn-brand mt-3" type="submit">Generate Notes</button>
    </form>
  </article>
  <article class="generated-output glass-card"><h2>Generated Output</h2><textarea id="prOutput" class="form-control" readonly></textarea><button id="copyPr" class="btn btn-brand mt-3" type="button">Copy Notes</button></article>
</section>
<script>
document.getElementById('prForm').addEventListener('submit',async e=>{
 e.preventDefault();const f=new FormData(e.target),v=k=>String(f.get(k)||'').trim().toUpperCase();
 if(!v('exam_name')||!v('id_confirmed')||!v('phone_location')||!v('security_scan')||!v('camera_view')||!v('third_party')){showToast('Please complete all required fields.','warning');return;}
 let launch='NOT PROVIDED';if(f.get('launch_time'))launch=new Date(String(f.get('launch_time'))).toLocaleTimeString('en-US',{timeZone:'Asia/Manila',hour:'numeric',minute:'2-digit'}).toUpperCase();
 const out=`ID CONFIRMED // CELL PHONE LOCATION CONFIRMED: ${v('phone_location')} // SECURITY SCAN: ${v('security_scan')} // CAMERA VIEW: ${v('camera_view')} // THIRD PARTY, PETS OR CHILDREN: ${v('third_party')} // EXAM LAUNCH AT: ${launch}`;
 document.getElementById('prOutput').value=out;
 await fetch('api/pr-generator/save.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':f.get('csrf_token')},body:JSON.stringify({exam_name:v('exam_name'),generated_text:out})});
});
document.getElementById('copyPr').addEventListener('click',()=>{const t=document.getElementById('prOutput').value;if(t)navigator.clipboard.writeText(t).then(()=>showToast('NOTES COPIED SUCCESSFULLY. READY TO PASTE INTO SALESFORCE.'));});
</script>
