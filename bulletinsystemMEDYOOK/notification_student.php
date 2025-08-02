Can't create, edit, or upload … If your storage is full for 2+ years, your files may be deleted from Drive and Gmail.
from flask import Flask, session, jsonify
import mysql.connector
from datetime import datetime, timedelta

app = Flask(_name_)
app.secret_key = 'your_secret_key'

def get_db_connection():
    return mysql.connector.connect(
        host='localhost',
        user='your_db_user',
        password='your_db_password',
        database='your_db_name'
    )

@app.route('/student/notifications', methods=['GET'])
def student_notifications():
    # Check if user is logged in and is a student
    if 'user_id' not in session or session.get('role') != 'student':
        return jsonify({'success': False, 'error': 'Unauthorized'}), 403

    user_department_id = session.get('department_id')

    try:
        db = get_db_connection()
        cursor = db.cursor(dictionary=True)

        # Get bulletins in student's department (new/archived in last 7 days)
        last_7_days = datetime.now() - timedelta(days=7)

        query = """
        SELECT bulletin_id, title, status, created_at, expiration_date
        FROM bulletins_tbl
        WHERE department_id = %s
        AND (created_at >= %s OR (status = 'archived' AND expiration_date >= %s))
        ORDER BY created_at DESC
        """
        cursor.execute(query, (user_department_id, last_7_days, last_7_days))
        bulletins = cursor.fetchall()

        return jsonify({'success': True, 'notifications': bulletins})

    except Exception as e:
        return jsonify({'success': False, 'error': str(e)})
    finally:
        cursor.close()
        db.close()

        <button id="notifBtn">
     <span id="notifCount" style="color:red;"></span>
</button>

<script>
fetch('/student/notifications')
  .then(response => response.json())
  .then(data => {
    if (data.success && data.notifications.length > 0) {
        document.getElementById('notifCount').innerText = data.notifications.length;
    }
  });
</script> 

    