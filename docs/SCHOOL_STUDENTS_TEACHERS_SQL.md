# School-specific students and teachers (phpMyAdmin SQL)

Use these queries in phpMyAdmin. Change `1` to the school id you want, or use the school-name / all-schools versions.

Teachers use `role_id = 4` in `sm_staffs`.  
`school_id = 4` is the City Education Office and is skipped in the “all schools” queries.

## 1) List schools (to get the id)

```sql
SELECT id, school_name, domain, active_status
FROM sm_schools
ORDER BY id;
```

## 2) Students for one school

```sql
SELECT
    s.id,
    s.admission_no,
    s.full_name,
    s.first_name,
    s.last_name,
    sc.school_name,
    s.academic_id,
    s.active_status
FROM sm_students s
JOIN sm_schools sc ON sc.id = s.school_id
WHERE s.school_id = 1
  AND s.active_status = 1
ORDER BY s.full_name;
```

Count only:

```sql
SELECT sc.school_name, COUNT(*) AS students
FROM sm_students s
JOIN sm_schools sc ON sc.id = s.school_id
WHERE s.school_id = 1
  AND s.active_status = 1
GROUP BY sc.school_name;
```

## 3) Teachers for one school

```sql
SELECT
    st.id,
    st.staff_no,
    st.full_name,
    st.first_name,
    st.last_name,
    st.email,
    st.mobile,
    sc.school_name,
    st.role_id,
    st.active_status
FROM sm_staffs st
JOIN sm_schools sc ON sc.id = st.school_id
WHERE st.school_id = 1
  AND st.role_id = 4
  AND st.active_status = 1
ORDER BY st.full_name;
```

Count only:

```sql
SELECT sc.school_name, COUNT(*) AS teachers
FROM sm_staffs st
JOIN sm_schools sc ON sc.id = st.school_id
WHERE st.school_id = 1
  AND st.role_id = 4
  AND st.active_status = 1
GROUP BY sc.school_name;
```

## 4) Optional: all schools at once

Students:

```sql
SELECT sc.id, sc.school_name, COUNT(s.id) AS students
FROM sm_schools sc
LEFT JOIN sm_students s
  ON s.school_id = sc.id AND s.active_status = 1
WHERE sc.id <> 4
GROUP BY sc.id, sc.school_name
ORDER BY sc.school_name;
```

Teachers:

```sql
SELECT sc.id, sc.school_name, COUNT(st.id) AS teachers
FROM sm_schools sc
LEFT JOIN sm_staffs st
  ON st.school_id = sc.id AND st.role_id = 4 AND st.active_status = 1
WHERE sc.id <> 4
GROUP BY sc.id, sc.school_name
ORDER BY sc.school_name;
```
