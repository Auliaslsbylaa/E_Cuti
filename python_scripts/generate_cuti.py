import sys
import json
import os
from docx import Document

# --- Fungsi Pengganti Placeholder yang Mempertahankan Formatting ---
def replace_placeholders(doc, data):
    
    # Fungsi inti untuk mengganti placeholder dalam satu paragraf
    def replace_in_element(element, data):
        text = element.text
        
        for key, value in data.items():
            placeholder = '{{' + key + '}}'
            
            if placeholder in text:
                # Mengganti placeholder di dalam teks
                new_text = text.replace(placeholder, str(value))
                
                # Menghapus semua runs (segmen pemformatan) yang ada
                for run in element.runs:
                    run.clear() # Hapus konten run
                    
                # Menambahkan teks baru. Ini akan mewarisi gaya paragraf induk.
                element.add_run(new_text)

    # 1. Iterasi Paragraf (Body Dokumen)
    for p in doc.paragraphs:
        replace_in_element(p, data)

    # 2. Iterasi Tabel (Penting untuk template cuti)
    for table in doc.tables:
        for row in table.rows:
            for cell in row.cells:
                for p in cell.paragraphs:
                    replace_in_element(p, data)

# --- LOGIKA UTAMA SCRIPT ---
if __name__ == "__main__":
    
    if len(sys.argv) != 3:
        sys.stderr.write("Usage: python generate_cuti.py <json_file_path> <output_filename_with_path>\n")
        sys.exit(1)

    # 1. Menerima Argumen
    json_file_path = sys.argv[1]
    output_file_path = sys.argv[2] 
    
    # Lokasi Template Cuti (Asumsi sejajar dengan script ini)
    template_file = os.path.join(os.path.dirname(__file__), "template_pemberian_cuti.docx") 

    try:
        # 2. BACA DATA DARI FILE JSON
        with open(json_file_path, 'r') as f:
            data_cuti = json.load(f)
        
    except (FileNotFoundError, json.JSONDecodeError) as e:
        sys.stderr.write(f"Error reading JSON data file: {e}\n")
        sys.exit(1)
        
    try:
        # 3. Muat Template
        if not os.path.exists(template_file):
             sys.stderr.write(f"Error: Template cuti '{template_file}' not found. Check file location.\n")
             sys.exit(1)
             
        doc = Document(template_file)

        # 4. Isi Data
        replace_placeholders(doc, data_cuti)

        # 5. Simpan File Output
        output_dir = os.path.dirname(output_file_path)
        if not os.path.exists(output_dir):
            os.makedirs(output_dir, exist_ok=True)
            
        doc.save(output_file_path)
        
        print(output_file_path) 
        sys.exit(0)
        
    except Exception as e:
        sys.stderr.write(f"An unexpected error occurred during document generation: {e}\n")
        sys.exit(1)