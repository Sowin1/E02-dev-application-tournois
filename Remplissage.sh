rm -r ./Python/.venv 
python3 -m venv ./Python/.venv
source ./Python/.venv/bin/activate 
pip install pymysql
pip install lorem-text
./Python/.venv/bin/python ./Python/creationDonnée.py
rm -r ./Python/.venv 