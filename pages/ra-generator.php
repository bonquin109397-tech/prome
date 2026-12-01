<section class="generator-layout">
  <article class="generator-form glass-card">
    <form id="raForm">
      <?= csrf_field() ?>
      <div class="field-row">
        <div><label class="form-label">Exam Name</label><input class="form-control" name="exam_name" required list="examNames"><datalist id="examNames"></datalist></div>
        <div><label class="form-label">ID Type</label><input class="form-control" name="id_type" required></div>
      </div>
      <div class="field-row mt-3">
        <div><label class="form-label">Expiration Date</label><input class="form-control" name="expiration" type="date" required></div>
        <div><label class="form-label">Phone Location</label><select class="form-select" name="phone_location" required><option value="">Select location</option><?php foreach(['INSIDE - BEDROOM','INSIDE - SHELF','INSIDE - OTHER TABLE','INSIDE - FLOOR','OUTSIDE - BEDROOM','OUTSIDE - HALLWAY','OUTSIDE - KITCHEN','OUTSIDE - BATHROOM','OUTSIDE - OTHER ROOM','OUTSIDE - OTHER OFFICE'] as $x): ?><option><?=e($x)?></option><?php endforeach ?></select></div>
      </div>
      <div class="field-row mt-3">
        <div><label class="form-label">Environment Check</label><select class="form-select" name="environment" required><option value="">Select</option><option>CONFIRMED</option><option>NOT CONFIRMED</option><option>N/A</option></select></div>
        <div><label class="form-label">Security Check</label><select class="form-select" name="security" required><option value="">Select</option><option>CONFIRMED</option><option>NOT CONFIRMED</option><option>N/A</option></select></div>
      </div>
      <div class="field-row mt-3">
        <div><label class="form-label">Accommodation</label><select class="form-select" name="accommodation_status"><option>NO</option><option>YES</option></select></div>
        <div><label class="form-label">Chat Responsive</label><select class="form-select" name="chat" required><option value="">Select</option><option>YES</option><option>NO</option></select></div>
      </div>
      <div class="mt-3"><label class="form-label">Accommodation Details</label><textarea class="form-control" name="accommodation" rows="3" placeholder="Paste Salesforce accommodation details"></textarea></div>
      <div class="mt-3"><label class="form-label">Testing Materials</label><input class="form-control" name="materials" placeholder="Verified allowed materials"></div>
      <div class="mt-3"><label class="form-label">Other Notes</label><textarea class="form-control" name="other_notes" rows="2"></textarea></div>
      <button class="btn btn-brand mt-3" type="submit">Generate Notes</button>
    </form>
  </article>
  <article class="generated-output glass-card">
    <h2>Generated Output</h2>
    <textarea id="raOutput" class="form-control" readonly></textarea>
    <div class="d-flex gap-2 mt-3"><button id="copyRa" class="btn btn-brand" type="button">Copy Notes</button><button id="clearRa" class="btn btn-outline-secondary" type="button">Clear Form</button></div>
  </article>
</section>
<script>
document.getElementById('raForm').addEventListener('submit',async e=>{
 e.preventDefault();const f=new FormData(e.target),v=k=>String(f.get(k)||'').trim().toUpperCase();
 const accommodation=f.get('accommodation_status')==='YES'?v('accommodation'):'N/A';
 if(!v('exam_name')||!v('id_type')||!v('expiration')||!v('phone_location')||!v('environment')||!v('security')||!v('chat')){showToast('Please complete all required fields.','warning');return;}
 const output=`EXAM NAME: ${v('exam_name')} // ID TYPE: ${v('id_type')} // EXPIRATION: ${v('expiration')} // PHONE LOCATION: ${v('phone_location')} // ENVIRONMENT CHECK: ${v('environment')} // SECURITY CHECK: ${v('security')} // ACCOMMODATION: ${accommodation||'N/A'} // CHAT RESPONSIVE: ${v('chat')} // TESTING MATERIALS: ${v('materials')||'N/A'} // OTHER NOTES: ${v('other_notes')||'N/A'} // CANDIDATE TRANSFERRED TO THE PROPER AT`;
 document.getElementById('raOutput').value=output;
 await fetch('api/ra-generator/save.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':f.get('csrf_token')},body:JSON.stringify({exam_name:v('exam_name'),generated_text:output})});
});
document.getElementById('copyRa').addEventListener('click',()=>{const text=document.getElementById('raOutput').value;if(text)navigator.clipboard.writeText(text).then(()=>showToast('NOTES COPIED SUCCESSFULLY. READY TO PASTE INTO SALESFORCE.'));});
document.getElementById('clearRa').addEventListener('click',()=>{if(confirm('Clear all RA form fields?')){document.getElementById('raForm').reset();document.getElementById('raOutput').value='';}});
</script>
