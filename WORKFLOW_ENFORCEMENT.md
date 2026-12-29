# Workflow Enforcement System

## Overview
The ATS system now strictly enforces the workflow hierarchy as defined in `workflow.md`. Each step must be completed in order, and the system prevents users from skipping workflow stages.

## Workflow Steps (As Per workflow.md)

### Step 1: Client Shares Hiring Requirements
- **Location**: `/dashboard/client.php`
- **Action**: Client posts job requirement with role, skills, experience, number of positions
- **System**: Creates job record with status "open"
- **Notification**: BDE receives notification

### Step 2: BDE Creates Job Positions
- **Location**: `/pages/jobs.php`
- **Action**: BDE creates job in ATS based on client requirements
- **System**: Job created with client_id, department_id, and all details
- **Notification**: Department Head notified

### Step 3: BDE Assigns Jobs to Departments
- **Location**: `/pages/jobs.php` (Job creation/editing)
- **Action**: BDE selects one or more departments (Medical, Educational, Manufacturing, etc.)
- **System**: 
  - Primary department assigned to `jobs.department_id`
  - Additional departments added to `job_collaborations` table
  - **ENFORCEMENT**: BDE can ONLY assign to departments, NOT directly to Team Leads

### Step 4: Data Segregation
- **System**: Automatic department-wise data segregation
- **Access Control**: 
  - Department Head sees only their department's jobs
  - Team Leads see only jobs assigned to their department
  - Recruiters see only candidates for their assigned jobs
- **Security**: SQL queries filter by `department_id` at every level

### Step 5: Team Leads Receive Job Requirements
- **System**: **AUTOMATIC NOTIFICATION** to ALL Team Leads in the assigned department
- **Location**: Team Lead dashboard and notifications
- **Action**: System notifies all active Team Leads when job is assigned to their department
- **Function**: `notify_team_leads_on_job_assignment()`

### Step 6: Team Leads Distribute Tasks to Recruiters
- **Location**: `/pages/jobs.php` (Job assignment modal)
- **Action**: Team Lead assigns job to recruiters using job assignment feature
- **System**: Creates record in `job_assignments` table linking job, teamlead, and recruiter
- **Notification**: Both Team Lead and Recruiter notified

### Step 7: Recruiters Source Candidates
- **Location**: `/pages/candidates.php`
- **Action**: Recruiters source candidates, contact them, collect resumes, verify details
- **System**: Candidate record created with recruiter_id, job_id, and initial stage
- **Stage**: Starts at "Resume Screening" (stage 1)

### Step 8: Recruiters Update and Share Progress with Team Leads
- **Location**: `/pages/candidate-detail.php` or `/pages/pipeline.php`
- **Action**: Recruiter clicks "Submit to Team Lead" button
- **System**: 
  - **ENFORCEMENT**: Candidate MUST be submitted to TL before moving to advanced stages
  - Moves candidate to "Internal Review" stage (stage 8)
  - Logs submission in `candidate_pipeline`
- **Notification**: Team Lead receives notification
- **Function**: `validate_workflow_step()` enforces this requirement

### Step 9: Team Leads Review, Validate, and Consolidate
- **Location**: `/dashboard/teamlead.php` or `/pages/candidate-detail.php`
- **Action**: Team Lead reviews candidate data, validates information, consolidates updates
- **System**: Team Lead can:
  - View all candidates submitted by their recruiters
  - Review candidate profiles
  - Add notes and feedback
  - Forward to Senior TL when ready

### Step 10: Forward to Senior Team Leads
- **Location**: `/pages/candidate-detail.php`
- **Action**: Team Lead clicks "Forward to Senior TL" button
- **System**: 
  - **ENFORCEMENT**: Candidate MUST be in "Internal Review" stage (8) before forwarding
  - Moves candidate to "Senior TL Verification" stage (stage 9)
  - Logs forward action in `candidate_pipeline`
- **Notification**: Senior TL receives notification
- **Function**: `validate_workflow_step()` enforces this requirement

### Step 11: Senior Team Leads Analyze and Finalize
- **Location**: `/dashboard/seniortl.php` (Verification Queue)
- **Action**: Senior TL reviews candidate, validates quality, and finalizes
- **System**: 
  - **ENFORCEMENT**: Candidate MUST be in "Senior TL Verification" stage (9) before finalization
  - Moves candidate to "Technical Round" stage (stage 4) as finalized
  - Logs finalization in `candidate_pipeline` with comment "Senior TL finalized"
- **Function**: `validate_workflow_step()` enforces this requirement

### Step 12: System Auto-Updates BDE Dashboard
- **System**: **AUTOMATIC** when Senior TL finalizes candidate
- **Action**: System automatically:
  - Updates candidate visibility to BDE
  - Creates notification for BDE
  - Makes candidate appear in BDE dashboard "Ready for Client" section
- **Function**: `auto_update_bde_on_finalization()`
- **Location**: BDE dashboard shows finalized candidates automatically

### Step 13: BDE Reviews and Communicates to Client
- **Location**: `/dashboard/bde.php`
- **Action**: BDE reviews finalized candidates and shares with client
- **System**: 
  - BDE can see all finalized candidates in dashboard
  - BDE clicks "Share with Client" to submit candidate
  - Moves candidate to "Client Review" stage (stage 10)
  - Creates record in `client_submissions` table
- **Notification**: Client receives notification

### Step 14: Workflow Continues Until Filled
- **System**: Tracks job status, candidate status, and pipeline stages
- **Action**: Process repeats until all positions are filled
- **Status**: Job status changes to "closed" when positions filled

## Workflow Enforcement Functions

### `can_proceed_to_stage($candidate_id, $new_stage_id, $user_id)`
- Validates if a candidate can move to a new stage
- Enforces workflow rules based on current stage and user role
- Returns: `['allowed' => bool, 'message' => string]`

### `validate_workflow_step($candidate_id, $action, $user_id)`
- Validates specific workflow actions (submit_to_tl, forward_to_seniortl, finalize_candidate)
- Ensures prerequisites are met before allowing action
- Returns: `['valid' => bool, 'message' => string]`

### `notify_team_leads_on_job_assignment($job_id, $department_id)`
- Automatically notifies ALL Team Leads in a department when job is assigned
- Implements Step 5 requirement

### `auto_update_bde_on_finalization($candidate_id)`
- Automatically updates BDE dashboard when Senior TL finalizes candidate
- Implements Step 12 requirement

## Key Enforcement Rules

1. **Recruiters cannot skip Team Lead review**: Must submit to TL (stage 8) before advancing
2. **Team Leads cannot skip Senior TL review**: Must forward to Senior TL (stage 9) before finalization
3. **Senior TL must finalize before BDE visibility**: Candidate only visible to BDE after Senior TL finalization
4. **Department assignment is mandatory**: BDE must assign jobs to departments, not directly to Team Leads
5. **All Team Leads are notified**: When job assigned to department, ALL Team Leads in that department are notified

## Database Tables Used

- `jobs`: Job requirements with department_id
- `job_collaborations`: Multi-department job sharing
- `job_assignments`: Team Lead and Recruiter assignments
- `candidates`: Candidate profiles with current_stage_id
- `candidate_pipeline`: Complete workflow history with stage movements
- `notifications`: Workflow notifications at each step
- `activity_log`: Audit trail of all workflow actions

## Testing the Workflow

1. **Client creates requirement** → Check BDE receives notification
2. **BDE creates job and assigns to department** → Check Department Head and ALL Team Leads receive notifications
3. **Team Lead assigns to recruiter** → Check recruiter receives notification
4. **Recruiter adds candidate** → Candidate starts at stage 1
5. **Recruiter tries to skip TL review** → System blocks and requires submission to TL
6. **Recruiter submits to TL** → TL receives notification, candidate moves to stage 8
7. **TL forwards to Senior TL** → Senior TL receives notification, candidate moves to stage 9
8. **Senior TL finalizes** → BDE automatically receives notification, candidate visible in dashboard
9. **BDE shares with client** → Client receives notification, candidate moves to stage 10

## Files Modified

- `/includes/workflow.php` - New workflow enforcement functions
- `/config/config.php` - Includes workflow.php
- `/modules/jobs.php` - Notifies all Team Leads on job assignment
- `/modules/candidates.php` - Enforces workflow steps for submit_to_tl, forward_to_seniortl, finalize_candidate
- `/modules/pipeline.php` - Validates stage progression
- `/dashboard/bde.php` - Shows finalized candidates automatically

