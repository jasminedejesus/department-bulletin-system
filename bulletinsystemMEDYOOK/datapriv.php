<?php
include("connections.php");
session_start();

// Get the role from URL parameter
$role = isset($_GET['role']) ? $_GET['role'] : 'student';

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Privacy Act</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins&display=swap" rel="stylesheet">
  <style>
    body {
      position: relative;
      background-color: #edeeeb;
      font-family: "Poppins", sans-serif;
      margin: 0;
      padding: 0;
    }

    .top-container {
      height: 25px;
      background: hsl(111, 23%, 28%);
      width: 100%;
    }

    .header-content {
      height: 50px;
      background: #fbfefb;
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 20px;
      border-bottom: 1px solid #e0e0e0;
    }

    .logo-img {
      height: 40px;
      width: auto;
    }

    .content-container {
      max-width: 1250px;
      margin: 20px auto;
      padding: 20px;
      background: white;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }

    h1 {
      text-align: center;
      font-size: 24px;
      margin-bottom: 20px;
      color: #333;
    }

    .section {
      margin-bottom: 25px;
    }

    .section-title {
      font-weight: bold;
      margin-bottom: 10px;
      color: #2c3e50;
    }

    ul {
      padding-left: 20px;
    }

    li {
      margin-bottom: 5px;
    }

    .consent-checkbox {
      margin: 20px 0;
      padding: 15px;
      background: #f8f9fa;
      border-radius: 5px;
    }

    .form-footer {
      display: flex;
      justify-content: space-between;
      margin-top: 30px;
      padding-top: 20px;
      border-top: 1px solid #eee;
    }

   .btn-agree {
  background-color: #3b5736;
  color: white;
  padding: 5px 10px;
  border: none;
  border-radius: 5px;
  font-weight: bold;
  display: block;
  margin: 0 auto;
  width: fit-content; /* Ensures the button doesn't stretch full width */
}
    .btn-agree:hover {
      background-color: #3b5736;
      color: #fff;
    }

    .signature-field {
      margin-top: 30px;
    }

    .signature-line {
      border-bottom: 1px solid #333;
      width: 300px;
      margin-bottom: 5px;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      .header-content {
        padding: 0 15px;
      }

      .admin-btn {
        width: 28px;
        height: 28px;
      }

      .logo-img {
        height: 35px;
      }

      .content-container {
        margin: 10px;
        padding: 15px;
      }
    }
  </style>
</head>

<body>
  <!-- Header Section -->
  <header>
    <div class="top-container"></div>
    <div class="header-content">
      <img src="img/cvsulogo.jpg" alt="CvSU Logo" class="logo-img">
    </div>
  </header>

  <main>
    <div class="content-container">
      <h1>DATA PRIVACY NOTICE AND CONSENT FORM</h1>
      
      <p><span class="university-name">Cavite State University (CvSU)</span> is required by law to process your personal information and sensitive personal information in order to safeguard academic freedom, uphold your right to quality education, and protect your right to data privacy in conformity with Republic Act No. 10173, otherwise known as the Data Privacy Act of 2012 , and its implementing rules and regulations. The said law can be viewed via  https://www.officialgazette.gov.ph/2012/08/15/republic-act-no-10173/.</p>
      
      <div class="section">
          <div class="section-title">Personal Information Collected and Stored</div>
          <p>The University collects, uses and keeps your personal information, which include but are not limited, to the following:</p>
          <ul>
              <li>Name, age, date of birth</li>
              <li>Address and contact details</li>
              <li>Educational records and Learner reference number (if any)</li>
              <li>Photograph or Image</li>
              <li>Signature</li>
              <li>Family data (names of parent or guardian, citizenship, civil status, etc.)</li>
              <li>Medical history and records</li>
              <li>Choice of campus and degree programs</li>
              <li>Socio-economic and geographic information about your household</li>
          </ul>
          <p>The following information is collected directly from you, your parents, legal guardian or other authorized representative during your application for admission and in the course of your residency in the University. We use this information to verify your identity, determine your eligibility to enroll in CvSSU, to document consent for the processing of personal data in the course of determining your eligibility to enroll in CvSU as well as for other educational related purposes such as but not limited to: evaluation of scholarship grants and financial assistance whenever applicable; providing medical or psychological and emotional assessment as needed; submission of various student services within the university (guidance services, infirmary services, etc.)</p>
      </div>
      
      <div class="section">
          <div class="section-title">Sensitive Personal Information Collected and Stored</div>
          <p>The University also processes sensitive personal information under the DPA. These include, but are not limited to: race, ethnicity, civil status, health information, governmental records and relevant financial information. Access to the data is restricted and given only to predetermined authorized personnel in relation to their specific function which requires them to access or process student or employee information.</p>
      </div>
      
      <div class="section">
          <div class="section-title">Disclosure</div>
          <p>To comply with its legal and regulatory duties, the University submits required information to relevant government agencies such as the Commission on Higher Education (CHED). As a rule, CvSU will only disclose your personal data to third parties with your consent. The University will disclose or share such information only when required or allowed by applicable laws.</p>
      </div>
      
      <div class="section">
          <div class="section-title">Security</div>
          <p>Your personal data is stored in physical repositories and secured databases managed by the University's Registrar, ICT Office and/or their counterparts in the CASU Campuses. The University has appropriate physical, technical and organizational security measures which ensure the confidentiality of your information. These measures will be reviewed over time and upgraded in line with technological developments and regulatory requirements. The University's General Data Privacy Notice can be viewed in the official Carlos Stass University website which may be updated from time to time, the updates effective from the date of posting. If you have questions about the DPA, you may email the University's Data Protection Officer at dpo@casu.edu.pk. You may personally check and update your data by contacting the University Registrar.</p>
      </div>

      <div class="section">
          <div class="section-title">Consent</div>
          <p>I have read the CvSU Privacy Notice and Consent Form, understood its contents and consent to the processing of my personal data. I understand that for the CvSU to carry out its functions as a state university pursuant to its charter, exercise its right to academic freedom under the 1987 Constitution, pursue its legitimate interests as allowed by the Data Privacy Act of 2012, and comply with legal obligations, lawful issuances or orders of other public authorities, as well as contractual obligations to me, CvSU must necessarily process my personal and sensitive personal information. I grant my consent to and recognize the authority of the CvSU to process my personal and sensitive personal information pursuant to the abovementioned privacy notice and applicable laws.</p>
      </div>
 
          <div class="form-footer">
        <div></div>
        <a href="<?php echo $role == 'professor' ? 'signup_professor.php' : 'signup_student.php'; ?>" 
           class="btn btn-agree">Continue</a>
      </div>
    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>

  </script>

</body>
</html>