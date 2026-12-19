SELECT 
		prm.*,
		(CASE
			WHEN assoc.id_iam_accessprofile_permission IS NOT NULL THEN 'Y'
			ELSE 'N'
			END) AS attached,
		d.ds_parent_tag
	FROM `IAM_ACCESSPROFILE_PERMISSION` assoc
	RIGHT JOIN `IAM_PERMISSION` prm
		ON prm.id_iam_permission = assoc.id_iam_permission
		AND assoc.id_iam_accessprofile = ?prfId?
	LEFT JOIN `IAM_PERMISSION_INTERDEPENDENCE` d
		ON d.id_iam_permission = prm.id_iam_permission
	ORDER BY prm.ds_title ASC