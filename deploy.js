const hre = require("hardhat");

async function main() {
  console.log("Deploying DocumentManagement contract...");
  
  const DocumentManagement = await hre.ethers.getContractFactory("DocumentManagement");
  const documentManagement = await DocumentManagement.deploy();

  await documentManagement.waitForDeployment();

  const contractAddress = await documentManagement.getAddress();
  const deploymentTx = documentManagement.deploymentTransaction();
  
  console.log("\n==========================================");
  console.log("✅ DocumentManagement deployed successfully!");
  console.log("==========================================");
  console.log("Contract Address:", contractAddress);
  if (deploymentTx) {
    console.log("Transaction Hash:", deploymentTx.hash);
    console.log("Block Number:", await hre.ethers.provider.getBlockNumber());
  }
  console.log("Network:", hre.network.name);
  console.log("==========================================");
  console.log("\n📝 Next steps:");
  console.log("1. Copy the contract address to your .env file:");
  console.log(`   CONTRACT_ADDRESS=${contractAddress}`);
  console.log("2. Update config/blockchain.php with the contract address");
  console.log("3. Verify contract on Etherscan (optional):");
  console.log(`   npx hardhat verify --network sepolia ${contractAddress}`);
  console.log("==========================================\n");
}

main()
  .then(() => process.exit(0))
  .catch((error) => {
    console.error("Deployment error:", error);
    process.exit(1);
  });