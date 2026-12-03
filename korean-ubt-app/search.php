<?php
require_once 'config.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Student</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .search-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            margin-bottom: 30px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #667eea;
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
            font-size: 0.95rem;
        }

        .search-form {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
        }

        .input-group {
            flex: 1;
            position: relative;
        }

        .input-group input {
            width: 100%;
            padding: 15px 20px;
            padding-left: 50px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: 'Poppins', sans-serif;
        }

        .input-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .input-group i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #667eea;
            font-size: 1.1rem;
        }

        .search-btn {
            padding: 15px 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Poppins', sans-serif;
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .search-btn:active {
            transform: translateY(0);
        }

        .result-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            display: none;
        }

        .result-card.show {
            display: block;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .student-profile {
            display: flex;
            gap: 30px;
            margin-bottom: 30px;
            align-items: center;
        }

        .student-image {
            flex-shrink: 0;
        }

        .student-image img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #667eea;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .no-image {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: white;
            border: 5px solid #667eea;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .student-info {
            flex: 1;
        }

        .student-info h2 {
            color: #333;
            font-size: 1.8rem;
            margin-bottom: 20px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .info-item {
            background: #f8f9ff;
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #667eea;
        }

        .info-label {
            color: #666;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            color: #333;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: none;
            animation: slideIn 0.3s ease;
        }

        .alert.show {
            display: block;
        }

        .alert-error {
            background: #fee;
            border-left: 4px solid #f44336;
            color: #c62828;
        }

        .alert-success {
            background: #e8f5e9;
            border-left: 4px solid #4caf50;
            color: #2e7d32;
        }

        .back-btn {
            display: inline-block;
            padding: 12px 30px;
            background: #f5f5f5;
            color: #667eea;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
            margin-top: 20px;
        }

        .back-btn:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
        }

        .loading {
            text-align: center;
            padding: 20px;
            display: none;
        }

        .loading.show {
            display: block;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            .search-card, .result-card {
                padding: 25px;
            }

            .search-form {
                flex-direction: column;
            }

            .student-profile {
                flex-direction: column;
                text-align: center;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="search-card">
            <div class="header">
                <h1><i class="fas fa-search"></i> Search Student</h1>
                <p>Enter mobile number to view student details</p>
            </div>

            <div class="alert alert-error" id="errorAlert"></div>
            <div class="alert alert-success" id="successAlert"></div>

            <form id="searchForm" class="search-form">
                <div class="input-group">
                    <i class="fas fa-mobile-alt"></i>
                    <input 
                        type="text" 
                        id="mobileNo" 
                        name="mobileNo" 
                        placeholder="Enter 10-digit mobile number"
                        maxlength="10"
                        pattern="[0-9]{10}"
                        required
                    >
                </div>
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i> Search
                </button>
            </form>

            <div class="loading" id="loading">
                <div class="spinner"></div>
                <p>Searching...</p>
            </div>
        </div>

        <div class="result-card" id="resultCard">
            <div class="student-profile">
                <div class="student-image" id="imageContainer">
                    <!-- Image will be inserted here -->
                </div>
                <div class="student-info">
                    <h2 id="studentName"></h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-id-card"></i> Student Code
                            </div>
                            <div class="info-value" id="studentCode"></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-birthday-cake"></i> Birthday
                            </div>
                            <div class="info-value" id="birthday"></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-phone"></i> Mobile Number
                            </div>
                            <div class="info-value" id="mobileNumber"></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">
                                <i class="fas fa-calendar-plus"></i> Registered Date
                            </div>
                            <div class="info-value" id="registeredDate"></div>
                        </div>
                    </div>
                </div>
            </div>
            <a href="index.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>
    </div>

    <script>
        const searchForm = document.getElementById('searchForm');
        const mobileInput = document.getElementById('mobileNo');
        const errorAlert = document.getElementById('errorAlert');
        const successAlert = document.getElementById('successAlert');
        const loading = document.getElementById('loading');
        const resultCard = document.getElementById('resultCard');

        // Auto-format mobile number input
        mobileInput.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        searchForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const mobileNo = mobileInput.value.trim();
            
            // Validation
            if (mobileNo.length !== 10) {
                showError('Please enter a valid 10-digit mobile number');
                return;
            }

            // Hide previous results and alerts
            hideAlerts();
            resultCard.classList.remove('show');
            loading.classList.add('show');

            try {
                const formData = new FormData();
                formData.append('mobileNo', mobileNo);

                const response = await fetch('search_student.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                loading.classList.remove('show');

                if (data.success) {
                    displayStudent(data.student);
                    resultCard.classList.add('show');
                } else {
                    showError(data.message);
                }
            } catch (error) {
                loading.classList.remove('show');
                showError('An error occurred while searching. Please try again.');
                console.error('Error:', error);
            }
        });

        function displayStudent(student) {
            document.getElementById('studentName').textContent = student.student_name;
            document.getElementById('studentCode').textContent = student.student_code;
            document.getElementById('birthday').textContent = formatDate(student.birthday);
            document.getElementById('mobileNumber').textContent = formatMobile(student.mobile_no);
            document.getElementById('registeredDate').textContent = formatDateTime(student.created_at);

            // Display image or placeholder
            const imageContainer = document.getElementById('imageContainer');
            if (student.image_filename) {
                imageContainer.innerHTML = `<img src="uploads/${student.image_filename}" alt="${student.student_name}">`;
            } else {
                const initials = student.student_name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
                imageContainer.innerHTML = `<div class="no-image">${initials}</div>`;
            }
        }

        function formatDate(dateString) {
            const options = { year: 'numeric', month: 'long', day: 'numeric' };
            return new Date(dateString).toLocaleDateString('en-US', options);
        }

        function formatDateTime(dateString) {
            const options = { 
                year: 'numeric', 
                month: 'short', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            };
            return new Date(dateString).toLocaleDateString('en-US', options);
        }

        function formatMobile(mobile) {
            return mobile.replace(/(\d{3})(\d{3})(\d{4})/, '$1 $2 $3');
        }

        function showError(message) {
            hideAlerts();
            errorAlert.textContent = message;
            errorAlert.classList.add('show');
            setTimeout(() => errorAlert.classList.remove('show'), 5000);
        }

        function showSuccess(message) {
            hideAlerts();
            successAlert.textContent = message;
            successAlert.classList.add('show');
            setTimeout(() => successAlert.classList.remove('show'), 5000);
        }

        function hideAlerts() {
            errorAlert.classList.remove('show');
            successAlert.classList.remove('show');
        }
    </script>
</body>
</html>