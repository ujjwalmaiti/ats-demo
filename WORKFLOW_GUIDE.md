# Complete Workflow Guide - Job Creation & Assignment Process

## 📋 Table of Contents
1. [Client Requirement Submission](#1-client-requirement-submission)
2. [BDE Review & Job Creation](#2-bde-review--job-creation)
3. [Department Assignment](#3-department-assignment)
4. [Team Lead Notification](#4-team-lead-notification)
5. [Team Assignment](#5-team-assignment)
6. [Recruiter Assignment](#6-recruiter-assignment)
7. [Candidate Management](#7-candidate-management)

---

## 1. Client Requirement Submission

### Step 1.1: Client Logs In
- **URL**: `http://localhost:8080/ats/dashboard/client.php`
- **Role**: Client
- **Action**: Client accesses their dashboard

### Step 1.2: Post New Requirement
- **Location**: Client Dashboard → Click "Post New Requirement" button
- **Form Fields**:
  - Position Name / Role * (e.g., "Senior PHP Developer")
  - Target Department * (Select from dropdown)
  - Budget / Salary Range (Optional)
  - Hiring Urgency (Standard/High/Urgent)
  - Additional Brief / Requirements (Optional)

### Step 1.3: Submit Requirement
- **What Happens**:
  - Requirement is saved with `is_requirement = 1`
  - Status set to `'requirement'` (not `'open'`)
  - **NO job is created automatically**
  - BDE receives notification: "New Client Requirement"
  - Requirement appears in BDE's "Client Requirements" page

### Step 1.4: View Requirements
- **URL**: `http://localhost:8080/ats/pages/client-requirements.php`
- **Status**: Shows as "REQUIREMENT" badge (yellow)
- **Action**: BDE can see all client requirements

---

## 2. BDE Review & Job Creation

### Step 2.1: BDE Reviews Requirements
- **URL**: `http://localhost:8080/ats/pages/client-requirements.php`
- **Role**: BDE
- **View**: All requirements from assigned clients

### Step 2.2: Convert Requirement to Job
- **Action**: Click "Convert Requirement to Job" button (briefcase icon)
- **Modal Opens**: Pre-filled with requirement data
- **Form Fields**:
  - Job Role / Designation * (Pre-filled from requirement)
  - Client * (Pre-filled)
  - Managing Departments * (Multi-select - Pre-filled with requirement department)
  - Location (Optional)
  - Job Type (Full Time/Part Time/Contract/Internship)
  - Openings (Number of positions)
  - Priority (Low/Medium/High/Urgent)
  - Min/Max Experience (Years)
  - Salary Min/Max (₹)
  - Deadline (Optional)
  - Job Description (Pre-filled)
  - Required Skills (Pre-filled)
  - Checkboxes:
    - ☐ Define & Finalize JD
    - ☐ Initiate Workflow

### Step 2.3: Submit Job Creation
- **What Happens**:
  - New job created with `is_requirement = 0` and `status = 'open'`
  - Original requirement marked as `converted_to_job_id = [new_job_id]`
  - Requirement status changed to `'closed'`
  - Requirement shows "CONVERTED" badge (green)
  - **Cannot convert same requirement again**

### Step 2.4: System Notifications Sent
- ✅ **Primary Department Head** receives notification
- ✅ **ALL Team Leads** in primary department receive notification
- ✅ **Collaborating Department Heads** (if multiple departments selected)
- ✅ **ALL Team Leads** in collaborating departments receive notification

---

## 3. Department Assignment

### Step 3.1: Job Appears in Jobs List
- **URL**: `http://localhost:8080/ats/pages/jobs.php`
- **Who Sees It**:
  - Admin: All jobs
  - BDE: All jobs
  - Department Head: Jobs in their department + shared jobs
  - Senior TL: Jobs in their department + shared jobs
  - Team Lead: Jobs assigned to them + department jobs
  - Recruiter: Jobs assigned to them

### Step 3.2: Job Details
- **Displayed Information**:
  - Job Title
  - Client Name
  - Department(s)
  - Priority Badge
  - Status Badge
  - Number of Candidates
  - Deadline
  - Actions Available

---

## 4. Team Lead Notification

### Step 4.1: Team Leads Receive Notification
- **Notification Type**: "New Job Requirement Assigned"
- **Message**: "A new job requirement '[Job Title]' has been assigned to your department. Please review and assign recruiters."
- **Link**: Direct link to job details page

### Step 4.2: Team Lead Dashboard
- **URL**: `http://localhost:8080/ats/dashboard/teamlead.php`
- **Section**: "Unassigned Requirements"
- **Shows**: Jobs in their department that don't have active assignments yet

### Step 4.3: View Job Details
- **Action**: Click on job from dashboard or jobs list
- **URL**: `http://localhost:8080/ats/pages/jobs.php?id=[job_id]`
- **Can See**:
  - Full job description
  - Requirements
  - Client information
  - Current assignments (if any)

---

## 5. Team Assignment

### Step 5.1: Assign Team Button
- **Who Can Assign**:
  - ✅ Admin
  - ✅ BDE
  - ✅ Department Head (for their department)
  - ✅ Senior TL (for their department)
  - ✅ Team Lead (for their department)
- **Location**: Jobs page → Actions column → "Assign Team" button

### Step 5.2: Assign Team Modal Opens
- **Shows**:
  - Job Title
  - **Existing Assignments Section** (if any):
    - Lists current Team Lead → Recruiter pairs
    - Shows assignment dates
  - **Team Lead Dropdown**:
    - Only shows Team Leads from job's department(s)
    - Filters based on primary + collaborating departments
  - **Recruiter Dropdown**:
    - Only shows Recruiters from job's department(s)
    - Filters based on primary + collaborating departments

### Step 5.3: Select Team Lead & Recruiter
- **Team Lead**: Select from filtered list (only from job's department)
- **Recruiter**: Select from filtered list (only from job's department)
- **Validation**: 
  - Both fields required
  - Cannot assign same Team Lead + Recruiter combination twice
  - Error shown if assignment already exists

### Step 5.4: Submit Assignment
- **What Happens**:
  - Assignment saved to `job_assignments` table
  - Status set to `'active'`
  - **Team Lead receives notification**: "You have been assigned as TL for: [Job Title]"
  - **Recruiter receives notification**: "You have been assigned to recruit for: [Job Title]"
  - Activity logged
  - Page refreshes to show updated assignment count

### Step 5.5: View Assignments
- **In Modal**: Existing assignments shown at top
- **On Job Page**: Assignment count displayed
- **In Dashboard**: Team Leads see assigned jobs in their dashboard

---

## 6. Recruiter Assignment

### Step 6.1: Recruiter Receives Notification
- **Notification Type**: "Job Assigned"
- **Message**: "You have been assigned to recruit for: [Job Title]"
- **Link**: Direct link to job/candidates page

### Step 6.2: Recruiter Dashboard
- **URL**: `http://localhost:8080/ats/dashboard/recruiter.php`
- **Shows**:
  - Assigned Jobs count
  - Active Candidates count
  - Jobs assigned to them

### Step 6.3: View Assigned Jobs
- **URL**: `http://localhost:8080/ats/pages/jobs.php`
- **Filter**: Only shows jobs where recruiter is assigned
- **Can See**: Job details, requirements, current candidates

---

## 7. Candidate Management

### Step 7.1: Add Candidates
- **URL**: `http://localhost:8080/ats/pages/candidates.php?job_id=[job_id]`
- **Action**: Click "Add Candidate" button
- **Form**: Fill candidate details
- **Auto-Assignment**: Candidate automatically linked to:
  - Job ID
  - Recruiter ID (from job assignment)
  - Team Lead ID (from job assignment)

### Step 7.2: Candidate Pipeline
- **Stages**: 
  1. Applied
  2. Screening
  3. Shortlisted
  4. Technical Round
  5. Final Interview
  6. Offer
  7. Offer Accepted
  8. Joined
  9. Rejected
  10. Not Interested

### Step 7.3: Workflow Progression
- **Recruiter**: Can move candidates through initial stages
- **Team Lead**: Reviews and forwards to Senior TL
- **Senior TL**: Finalizes candidates
- **BDE**: Receives finalized candidates for client submission

---

## 🔄 Complete Flow Diagram

```
CLIENT
  │
  ├─> Post Requirement
  │   └─> Status: 'requirement'
  │   └─> is_requirement: 1
  │
  │
BDE
  │
  ├─> View Requirements
  │   └─> See all client requirements
  │
  ├─> Convert to Job
  │   └─> Create Job (is_requirement: 0, status: 'open')
  │   └─> Mark requirement as converted
  │
  ├─> Select Department(s)
  │   └─> Primary Department
  │   └─> Collaborating Departments (optional)
  │
  │
SYSTEM NOTIFICATIONS
  │
  ├─> Department Head (Primary)
  ├─> ALL Team Leads (Primary Dept)
  ├─> Department Head (Collaborating)
  └─> ALL Team Leads (Collaborating Depts)
  │
  │
DEPARTMENT HEAD / SENIOR TL / TEAM LEAD
  │
  ├─> View Unassigned Jobs
  │   └─> See jobs in their department
  │
  ├─> Assign Team
  │   ├─> Select Team Lead (from job's dept only)
  │   ├─> Select Recruiter (from job's dept only)
  │   └─> Submit Assignment
  │
  │
SYSTEM NOTIFICATIONS
  │
  ├─> Team Lead: "Assigned as TL"
  └─> Recruiter: "Assigned to recruit"
  │
  │
RECRUITER
  │
  ├─> View Assigned Jobs
  ├─> Add Candidates
  └─> Manage Pipeline
  │
  │
TEAM LEAD
  │
  ├─> Review Candidates
  ├─> Forward to Senior TL
  └─> Monitor Progress
  │
  │
SENIOR TL
  │
  ├─> Finalize Candidates
  └─> Approve for Client Submission
  │
  │
BDE
  │
  ├─> Submit to Client
  └─> Track Client Feedback
```

---

## 📝 Key Points to Remember

### ✅ Requirements vs Jobs
- **Requirements**: Created by clients, status = 'requirement', cannot be assigned
- **Jobs**: Created by BDE, status = 'open', can be assigned to teams

### ✅ Department Filtering
- Team Leads and Recruiters shown in "Assign Team" are **ONLY** from:
  - Job's primary department
  - Job's collaborating departments
- Users from other departments are **hidden** from dropdowns

### ✅ Assignment Rules
- One job can have **multiple** Team Lead + Recruiter assignments
- Same Team Lead + Recruiter combination **cannot** be assigned twice
- Assignments are department-specific

### ✅ Notification Flow
1. Client posts requirement → BDE notified
2. BDE creates job → Department Head + ALL Team Leads notified
3. Team assigned → Team Lead + Recruiter notified
4. Candidate finalized → BDE notified

### ✅ Access Control
- **Admin/BDE**: Can see and assign all jobs
- **Department Head**: Can assign jobs in their department
- **Team Lead**: Can assign jobs in their department (usually themselves)
- **Recruiter**: Can only see jobs assigned to them

---

## 🎯 Quick Reference: URLs

| Page | URL | Role Access |
|------|-----|-------------|
| Client Dashboard | `/dashboard/client.php` | Client |
| Client Requirements | `/pages/client-requirements.php` | Client, BDE, Admin |
| BDE Dashboard | `/dashboard/bde.php` | BDE |
| Jobs List | `/pages/jobs.php` | All (filtered by role) |
| Assign Team Modal | (Opens from Jobs page) | Admin, BDE, Dept Head, Senior TL, Team Lead |
| Candidates | `/pages/candidates.php` | All (filtered by assignments) |
| Team Lead Dashboard | `/dashboard/teamlead.php` | Team Lead |

---

## 🔍 Troubleshooting

### Issue: "This assignment already exists"
- **Solution**: Check existing assignments shown in modal
- **Prevention**: Review assignments before adding new ones

### Issue: Team Leads/Recruiters not showing in dropdown
- **Check**: 
  - User's `department_id` matches job's department
  - User's `role` is 'teamlead' or 'recruiter'
  - User's `is_active` = 1

### Issue: Requirement cannot be converted
- **Check**: 
  - Requirement already converted (`converted_to_job_id` is set)
  - Look for "CONVERTED" badge on requirement

### Issue: Notifications not received
- **Check**:
  - User's notification settings
  - User's department matches job's department
  - User's role matches notification criteria

---

## 📊 Database Tables Involved

1. **jobs**: Stores requirements and jobs
   - `is_requirement`: 1 = requirement, 0 = job
   - `status`: 'requirement', 'open', 'closed', etc.
   - `converted_to_job_id`: Links requirement to converted job

2. **job_assignments**: Stores team assignments
   - `job_id`: Job being assigned
   - `teamlead_id`: Assigned Team Lead
   - `recruiter_id`: Assigned Recruiter
   - `status`: 'active' or 'inactive'

3. **job_collaborations**: Stores department collaborations
   - `job_id`: Job being shared
   - `department_id`: Collaborating department

4. **notifications**: Stores all notifications
   - `user_id`: Recipient
   - `message`: Notification content
   - `link`: URL to related page

5. **candidates**: Stores candidate data
   - `job_id`: Assigned job
   - `recruiter_id`: Assigned recruiter
   - `current_stage_id`: Current pipeline stage

---

**End of Workflow Guide**

