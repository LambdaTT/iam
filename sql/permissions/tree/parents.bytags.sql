WITH RECURSIVE tree AS (
    -- 1. Caso Base: permissões iniciais passadas no parâmetro
    SELECT
        p.*
      FROM `IAM_PERMISSION` p
      WHERE p.ds_tag IN ?tags?

    UNION

    -- 2. Passo Recursivo: busca os pais ligando ds_parent_tag ao ds_tag da permissão pai
    SELECT
        parent.*
      FROM tree t
      JOIN `IAM_PERMISSION_INTERDEPENDENCE` d
        ON d.id_iam_permission = t.id_iam_permission
      JOIN `IAM_PERMISSION` parent
        ON parent.ds_tag = d.ds_parent_tag
)
SELECT * FROM tree
WHERE ds_tag NOT IN ?tags?;
          