WITH RECURSIVE tree AS (
  SELECT 
      p.*
    FROM `IAM_PERMISSION` p
    WHERE p.ds_tag IN ?tags?

  UNION

  SELECT 
      child.*
    FROM tree t
    JOIN `IAM_PERMISSION_INTERDEPENDENCE` d
      ON d.ds_parent_tag = t.ds_tag
    JOIN `IAM_PERMISSION` child
      ON child.id_iam_permission = d.id_iam_permission
)
SELECT * FROM tree
WHERE ds_tag NOT IN ?tags?