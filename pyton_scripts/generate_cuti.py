import sys
import json
import os
# Ganti import docx dengan docxtpl yang lebih cocok untuk template
from docxtpl import DocxTemplate

# --- LOGIKA UTAMA SCRIPT ---
if __name__ == "__main__":
    
    # Menambahkan pengecekan apakah library docxtpl sudah terinstall
    try:
        from docxtpl import DocxTemplate
    except ImportError:
        # Jika docxtpl belum terinstall, script akan memberitahu user melalui stderr
        sys.stderr.write("Fatal Error: Python library 'docxtpl' is not installed. Run 'pip install docxtpl'.\n")
        sys.exit(1)

    if len(sys.argv) != 3:
        sys.stderr.write("Usage: python generate_cuti.py <json_file_path> <output_filename_with_path>\n")
        sys.exit(1)

    # 1. Menerima Argumen
    json_file_path = sys.argv[1]
    output_file_path = sys.argv[2] 
    
    # --- Konfigurasi Lokasi Template ---
    # Asumsi: Template berada di direktori yang sama dengan skrip ini
    template_file = os.path.join(os.path.dirname(__file__), "template_pemberian_cuti.docx") 

    try:
        # 2. BACA DATA DARI FILE JSON
        with open(json_file_path, 'r') as f:
            data_cuti = json.load(f)
        
    except (FileNotFoundError, json.JSONDecodeError) as e:
        sys.stderr.write(f"Error reading JSON data file ({json_file_path}): {e}\n")
        sys.exit(1)
        
    try:
        # 3. Muat Template
        if not os.path.exists(template_file):
             # Jika template tidak ditemukan, beri pesan error yang jelas
             sys.stderr.write(f"Fatal Error: Template DOCX not found. Check file '{template_file}' exists.\n")
             sys.exit(1)
             
        # Inisialisasi DocxTemplate
        doc = DocxTemplate(template_file)

        # 4. Isi Data (Context untuk docxtpl)
        # data_cuti sudah berupa dictionary yang siap digunakan sebagai context
        doc.render(data_cuti)

        # 5. Simpan File Output
        output_dir = os.path.dirname(output_file_path)
        if not os.path.exists(output_dir):
            os.makedirs(output_dir, exist_ok=True)
            
        doc.save(output_file_path)
        
        # Sukses
        sys.exit(0)
        
    except Exception as e:
        # Menangkap semua error lain (misalnya izin tulis, masalah docxtpl)
        sys.stderr.write(f"An unexpected error occurred during document generation: {e}\n")
        sys.exit(1)